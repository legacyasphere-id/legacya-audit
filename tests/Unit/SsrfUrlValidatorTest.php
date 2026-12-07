<?php

use App\Exceptions\UnsafeAuditUrlException;
use App\Services\Audit\SsrfSafeHttpFetcher;
use App\Services\Audit\UrlSafetyValidator;
use Illuminate\Support\Facades\Http;

test('it normalizes bare domains to https and resolves public ips', function (): void {
    $validator = new UrlSafetyValidator(fn (string $host): array => ['93.184.216.34']);

    $resolved = $validator->validateAndResolve('kliniksehat.co.id');

    expect($resolved['url'])->toBe('https://kliniksehat.co.id/')
        ->and($resolved['host'])->toBe('kliniksehat.co.id')
        ->and($resolved['port'])->toBe(443)
        ->and($resolved['pinned_ip'])->toBe('93.184.216.34');
});

test('it blocks non-http schemes, non-standard ports, and embedded credentials', function (string $unsafeUrl, string $expectedCode): void {
    $validator = new UrlSafetyValidator(fn (): array => ['93.184.216.34']);

    expect(fn () => $validator->validateAndResolve($unsafeUrl))
        ->toThrow(fn (UnsafeAuditUrlException $e) => expect($e->errorCode)->toBe($expectedCode));
})->with([
    ['file:///etc/passwd', 'invalid_scheme'],
    ['ftp://example.com/resource', 'invalid_scheme'],
    ['https://example.com:8080/', 'invalid_port'],
    ['http://admin:secret@example.com/', 'credentials_forbidden'],
]);

test('it blocks loopback, rfc1918, cloud metadata, and ipv6 private addresses', function (string $blockedIp): void {
    $validator = new UrlSafetyValidator(fn (): array => [$blockedIp]);

    expect(fn () => $validator->validateAndResolve('https://target.example.com'))
        ->toThrow(fn (UnsafeAuditUrlException $e) => expect($e->errorCode)->toBe('private_ip'));
})->with([
    'loopback' => ['127.0.0.1'],
    'rfc1918-10' => ['10.0.0.5'],
    'rfc1918-172' => ['172.16.12.4'],
    'rfc1918-192' => ['192.168.1.1'],
    'aws-metadata' => ['169.254.169.254'],
    'cgnat' => ['100.64.0.10'],
    'ipv6-loopback' => ['::1'],
    'ipv6-unique-local' => ['fd00::1'],
    'ipv6-link-local' => ['fe80::1'],
    'ipv4-mapped-metadata' => ['::ffff:169.254.169.254'],
]);

test('it blocks redirect hops that point to private or metadata ips and enforces max 3 redirects', function (): void {
    $validator = new UrlSafetyValidator(function (string $host): array {
        return $host === 'metadata.internal.org' ? ['169.254.169.254'] : ['93.184.216.34'];
    });
    $fetcher = new SsrfSafeHttpFetcher($validator);

    Http::fake([
        'https://public-brand.com/*' => Http::response('', 302, ['Location' => 'http://metadata.internal.org/latest/meta-data']),
    ]);

    expect(fn () => $fetcher->fetchText('https://public-brand.com/'))
        ->toThrow(fn (UnsafeAuditUrlException $e) => expect($e->errorCode)->toBe('private_ip'));

    Http::fake([
        'https://hop1.example.com/*' => Http::response('', 301, ['Location' => 'https://hop2.example.com/']),
        'https://hop2.example.com/*' => Http::response('', 301, ['Location' => 'https://hop3.example.com/']),
        'https://hop3.example.com/*' => Http::response('', 301, ['Location' => 'https://hop4.example.com/']),
        'https://hop4.example.com/*' => Http::response('', 301, ['Location' => 'https://hop5.example.com/']),
    ]);

    expect(fn () => $fetcher->fetchText('https://hop1.example.com/'))
        ->toThrow(fn (UnsafeAuditUrlException $e) => expect($e->errorCode)->toBe('too_many_redirects'));
});

test('it enforces the 2mb response body cap', function (): void {
    config()->set('audit.http.max_bytes', 1024);
    $validator = new UrlSafetyValidator(fn (): array => ['93.184.216.34']);
    $fetcher = new SsrfSafeHttpFetcher($validator);

    Http::fake([
        'https://oversized.example.com/*' => Http::response(str_repeat('A', 2048), 200, ['Content-Type' => 'text/html']),
    ]);

    expect(fn () => $fetcher->fetchText('https://oversized.example.com/'))
        ->toThrow(fn (UnsafeAuditUrlException $e) => expect($e->errorCode)->toBe('response_too_large'));
});
