<?php

namespace App\Services\Audit;

use App\Exceptions\UnsafeAuditUrlException;
use Closure;

class UrlSafetyValidator
{
    /** @var Closure(string): array<int, string> */
    private Closure $dnsResolver;

    /**
     * @param (Closure(string): array<int, string>)|null $dnsResolver
     */
    public function __construct(?Closure $dnsResolver = null)
    {
        $this->dnsResolver = $dnsResolver ?? static function (string $host): array {
            $ips = [];
            $records = @dns_get_record($host, DNS_A + DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (! empty($record['ip'])) {
                        $ips[] = $record['ip'];
                    }
                    if (! empty($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }

            if ($ips === []) {
                $fallback = @gethostbynamel($host);
                if (is_array($fallback)) {
                    $ips = array_merge($ips, $fallback);
                }
            }

            return array_values(array_unique($ips));
        };
    }

    public function normalizeInputUrl(string $rawUrl): string
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            throw new UnsafeAuditUrlException('empty_url', 'Website URL is required.');
        }

        if (! preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $trimmed)) {
            if (str_contains($trimmed, ':') && preg_match('#^[a-zA-Z]+:#', $trimmed)) {
                throw new UnsafeAuditUrlException('invalid_scheme', 'Only http and https URLs are permitted.');
            }
            $trimmed = 'https://'.$trimmed;
        }

        return $trimmed;
    }

    /**
     * @return array{url: string, scheme: string, host: string, port: int, pinned_ip: string}
     */
    public function validateAndResolve(string $rawUrl): array
    {
        $candidate = $this->normalizeInputUrl($rawUrl);
        $parts = parse_url($candidate);

        if ($parts === false || empty($parts['scheme'])) {
            throw new UnsafeAuditUrlException('malformed_url', 'Website URL format is invalid.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new UnsafeAuditUrlException('invalid_scheme', 'Only http and https URLs are permitted.');
        }

        if (empty($parts['host'])) {
            throw new UnsafeAuditUrlException('malformed_url', 'Website URL format is invalid.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeAuditUrlException('credentials_forbidden', 'Embedded URL credentials are not allowed.');
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (! in_array($port, [80, 443], true)) {
            throw new UnsafeAuditUrlException('invalid_port', 'Only standard ports 80 and 443 are permitted.');
        }

        $rawHost = trim($parts['host'], '[]');
        $asciiHost = function_exists('idn_to_ascii')
            ? (idn_to_ascii($rawHost, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: strtolower($rawHost))
            : strtolower($rawHost);
        $asciiHost = rtrim(strtolower($asciiHost), '.');

        if ($asciiHost === '' || in_array($asciiHost, ['localhost', 'localhost.localdomain'], true) || str_ends_with($asciiHost, '.local') || str_ends_with($asciiHost, '.internal')) {
            throw new UnsafeAuditUrlException('private_host', 'Local and internal hostnames are blocked.');
        }

        if (filter_var($asciiHost, FILTER_VALIDATE_IP) !== false) {
            if (! $this->isPublicIp($asciiHost)) {
                throw new UnsafeAuditUrlException('private_ip', 'Private, loopback, and metadata IPs are blocked.');
            }
            $ips = [$asciiHost];
        } else {
            $ips = ($this->dnsResolver)($asciiHost);
            if ($ips === []) {
                throw new UnsafeAuditUrlException('unresolvable_host', 'Domain could not be resolved via public DNS.');
            }
            foreach ($ips as $ip) {
                if (! $this->isPublicIp($ip)) {
                    throw new UnsafeAuditUrlException('private_ip', 'Domain resolves to a blocked private or reserved IP.');
                }
            }
        }

        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        }
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';
        $portPart = (($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)) ? '' : ':'.$port;
        $normalizedUrl = "{$scheme}://{$asciiHost}{$portPart}{$path}{$query}";

        return [
            'url' => $normalizedUrl,
            'scheme' => $scheme,
            'host' => $asciiHost,
            'port' => $port,
            'pinned_ip' => $ips[0],
        ];
    }

    public function extractNormalizedHost(string $rawUrl): string
    {
        $candidate = $this->normalizeInputUrl($rawUrl);
        $parts = parse_url($candidate);
        if ($parts === false || empty($parts['host'])) {
            throw new UnsafeAuditUrlException('malformed_url', 'Website URL format is invalid.');
        }
        $host = strtolower(rtrim(trim($parts['host'], '[]'), '.'));
        if (str_starts_with($host, 'www.') && substr_count($host, '.') >= 2) {
            $host = substr($host, 4);
        }

        return $host;
    }

    public function isPublicIp(string $ip): bool
    {
        $cleanIp = trim($ip, '[]');

        if (str_starts_with(strtolower($cleanIp), '::ffff:')) {
            $mappedV4 = substr($cleanIp, 7);
            if (filter_var($mappedV4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                return $this->isPublicIp($mappedV4);
            }
        }

        if (filter_var($cleanIp, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if (filter_var($cleanIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (filter_var($cleanIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($cleanIp);
            if ($long === false) {
                return false;
            }
            // CGNAT 100.64.0.0/10 and link-local 169.254.0.0/16
            if (($long & 0xFFC00000) === 0x64400000 || ($long & 0xFFFF0000) === 0xA9FE0000) {
                return false;
            }
        } else {
            $packed = @inet_pton($cleanIp);
            if ($packed === false || strlen($packed) !== 16) {
                return false;
            }
            $firstByte = ord($packed[0]);
            $secondByte = ord($packed[1]);
            // Unique local fc00::/7 or link-local fe80::/10 or loopback
            if (($firstByte & 0xFE) === 0xFC) {
                return false;
            }
            if ($firstByte === 0xFE && ($secondByte & 0xC0) === 0x80) {
                return false;
            }
        }

        return true;
    }
}
