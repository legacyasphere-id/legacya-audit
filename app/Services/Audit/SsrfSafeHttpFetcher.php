<?php

namespace App\Services\Audit;

use App\Exceptions\UnsafeAuditUrlException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SsrfSafeHttpFetcher
{
    public function __construct(
        private readonly UrlSafetyValidator $validator,
    ) {}

    /**
     * @return array{final_url: string, status: int, headers: array<string, mixed>, body: string, duration_ms: int}
     */
    public function fetchText(string $url, bool $allowNonHtmlText = false): array
    {
        $maxRedirects = (int) config('audit.http.max_redirects', 3);
        $timeout = (int) config('audit.http.timeout', 8);
        $connectTimeout = (int) config('audit.http.connect_timeout', 3);
        $maxBytes = (int) config('audit.http.max_bytes', 2097152);
        $userAgent = (string) config('audit.http.user_agent', 'LegacyaAuditBot/1.0');

        $currentUrl = $url;
        $startedAt = hrtime(true);

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $resolved = $this->validator->validateAndResolve($currentUrl);

            $curlOptions = [];
            if (defined('CURLOPT_RESOLVE')) {
                $curlOptions[CURLOPT_RESOLVE] = [
                    "{$resolved['host']}:{$resolved['port']}:{$resolved['pinned_ip']}",
                ];
            }

            try {
                $response = Http::withoutRedirecting()
                    ->timeout($timeout)
                    ->connectTimeout($connectTimeout)
                    ->withUserAgent($userAgent)
                    ->withHeaders([
                        'Accept' => 'text/html,application/xhtml+xml,text/plain,application/xml;q=0.9,*/*;q=0.1',
                        'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
                    ])
                    ->withOptions([
                        'curl' => $curlOptions,
                    ])
                    ->get($resolved['url']);
            } catch (ConnectionException $e) {
                throw new UnsafeAuditUrlException('connection_failed', 'Target website timed out or refused connection.');
            }

            $status = $response->status();

            if (in_array($status, [301, 302, 303, 307, 308], true)) {
                if ($hop === $maxRedirects) {
                    throw new UnsafeAuditUrlException('too_many_redirects', 'Website exceeded maximum allowed redirects (3).');
                }

                $location = trim((string) $response->header('Location'));
                if ($location === '') {
                    throw new UnsafeAuditUrlException('invalid_redirect', 'Redirect response missing Location header.');
                }

                $currentUrl = $this->resolveRedirectUrl($resolved['url'], $location);

                continue;
            }

            $contentLengthHeader = $response->header('Content-Length');
            if ($contentLengthHeader !== '' && is_numeric($contentLengthHeader) && (int) $contentLengthHeader > $maxBytes) {
                throw new UnsafeAuditUrlException('response_too_large', 'Response exceeded the 2 MB safety limit.');
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            if ($contentType !== '') {
                $allowedMime = $allowNonHtmlText
                    ? ['text/plain', 'text/html', 'application/xml', 'text/xml', 'text/markdown', 'application/json']
                    : ['text/html', 'application/xhtml+xml', 'text/plain'];

                $matchesAllowed = false;
                foreach ($allowedMime as $mime) {
                    if (str_contains($contentType, $mime)) {
                        $matchesAllowed = true;
                        break;
                    }
                }
                if (! $matchesAllowed) {
                    throw new UnsafeAuditUrlException('unsupported_content_type', 'Target URL did not return an HTML or text document.');
                }
            }

            $body = $response->body();
            if (strlen($body) > $maxBytes) {
                throw new UnsafeAuditUrlException('response_too_large', 'Response body exceeded the 2 MB safety limit.');
            }

            $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

            return [
                'final_url' => $resolved['url'],
                'status' => $status,
                'headers' => $response->headers(),
                'body' => $body,
                'duration_ms' => max(1, $durationMs),
            ];
        }

        throw new UnsafeAuditUrlException('too_many_redirects', 'Website exceeded maximum allowed redirects.');
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        if ($base === false || empty($base['scheme']) || empty($base['host'])) {
            throw new UnsafeAuditUrlException('invalid_redirect', 'Unable to resolve relative redirect.');
        }

        $scheme = $base['scheme'];
        $host = $base['host'];
        $port = isset($base['port']) ? ':'.$base['port'] : '';

        if (str_starts_with($location, '//')) {
            return "{$scheme}:{$location}";
        }

        if (str_starts_with($location, '/')) {
            return "{$scheme}://{$host}{$port}{$location}";
        }

        $basePath = $base['path'] ?? '/';
        $dir = rtrim( str_replace('\\', '/', dirname($basePath)), '/');

        return "{$scheme}://{$host}{$port}{$dir}/{$location}";
    }
}
