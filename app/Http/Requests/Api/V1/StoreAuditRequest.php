<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAuditRequest extends FormRequest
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
            'brand_name' => ['required', 'string', 'min:2', 'max:120'],
            'category' => ['required', 'string', 'in:fnb,clinic,retail,b2b,other'],
            'website_url' => ['required', 'string', 'max:512'],
            'locale' => ['nullable', 'string', 'in:id,en'],
            'company_fax' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (trim((string) $this->input('company_fax', '')) !== '') {
                    $validator->errors()->add('company_fax', 'Automated spam submission rejected.');
                }
            },
        ];
    }
}
