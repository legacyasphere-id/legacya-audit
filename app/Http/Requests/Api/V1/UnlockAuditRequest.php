<?php

namespace App\Http\Requests\Api\V1;

use App\Actions\Audit\UnlockAuditAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class UnlockAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'contact_name' => ['required', 'string', 'min:2', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:120'],
            'whatsapp' => ['nullable', 'string', 'max:32', 'required_without:email'],
            'email' => ['nullable', 'email:rfc', 'max:190', 'required_without:whatsapp'],
            'consent_marketing' => ['nullable', 'boolean'],
            'sprint_interest' => ['nullable', 'string', 'max:64'],
            'company_fax' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (trim((string) $this->input('company_fax', '')) !== '') {
                    $validator->errors()->add('company_fax', 'Automated spam submission rejected.');

                    return;
                }

                $rawWa = trim((string) $this->input('whatsapp', ''));
                if ($rawWa !== '') {
                    try {
                        UnlockAuditAction::normalizeWhatsApp($rawWa);
                    } catch (InvalidArgumentException $e) {
                        $validator->errors()->add('whatsapp', $e->getMessage());
                    }
                }
            },
        ];
    }
}
