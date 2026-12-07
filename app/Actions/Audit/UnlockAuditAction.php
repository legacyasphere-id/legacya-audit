<?php

namespace App\Actions\Audit;

use App\Models\AuditLead;
use App\Models\AuditRequest;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UnlockAuditAction
{
    public static function normalizeWhatsApp(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9+]/', '', trim($raw)) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '08')) {
            $digits = '+62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '62')) {
            $digits = '+'.$digits;
        } elseif (str_starts_with($digits, '8')) {
            $digits = '+62'.$digits;
        } elseif (! str_starts_with($digits, '+')) {
            $digits = '+'.$digits;
        }

        if (! preg_match('/^\+[1-9][0-9]{7,15}$/', $digits)) {
            throw new InvalidArgumentException('Invalid WhatsApp E.164 phone number.');
        }

        return $digits;
    }

    /**
     * @param array{contact_name: string, company_name?: string|null, whatsapp?: string|null, email?: string|null, consent_marketing?: bool, sprint_interest?: string|null} $data
     * @return array{lead: AuditLead, raw_token: string}
     */
    public function execute(AuditRequest $audit, array $data): array
    {
        $whatsapp = self::normalizeWhatsApp($data['whatsapp'] ?? null);
        $email = isset($data['email']) && trim((string) $data['email']) !== ''
            ? strtolower(trim((string) $data['email']))
            : null;

        if ($whatsapp === null && $email === null) {
            throw new InvalidArgumentException('Provide either a valid WhatsApp number or email address.');
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        $lead = DB::transaction(function () use ($audit, $data, $whatsapp, $email, $tokenHash): AuditLead {
            $created = AuditLead::query()->create([
                'audit_request_id' => $audit->id,
                'contact_name' => trim($data['contact_name']),
                'company_name' => isset($data['company_name']) && trim((string) $data['company_name']) !== ''
                    ? trim((string) $data['company_name'])
                    : null,
                'whatsapp_e164' => $whatsapp,
                'email' => $email,
                'consent_marketing' => (bool) ($data['consent_marketing'] ?? true),
                'sprint_interest' => $data['sprint_interest'] ?? null,
                'unlocked_token_hash' => $tokenHash,
                'unlocked_at' => now(),
            ]);

            $audit->update(['is_unlocked' => true]);

            return $created;
        });

        return [
            'lead' => $lead,
            'raw_token' => $rawToken,
        ];
    }

    public function hasValidUnlockAccess(AuditRequest $audit, ?string $rawToken): bool
    {
        if ($rawToken === null || strlen($rawToken) < 32) {
            return false;
        }

        $hash = hash('sha256', $rawToken);

        return $audit->leads()->where('unlocked_token_hash', $hash)->exists();
    }
}
