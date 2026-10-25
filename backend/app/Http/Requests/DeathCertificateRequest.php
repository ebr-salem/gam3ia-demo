<?php

namespace App\Http\Requests;

use App\Services\ArabicDigits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class DeathCertificateRequest extends FormRequest
{
    /**
     * The certificate being updated, or null when creating.
     */
    abstract protected function certificateId(): ?int;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (is_string($this->input('certificate_number'))) {
            $merge['certificate_number'] = ArabicDigits::normalize($this->input('certificate_number'));
        }

        if (is_string($this->input('father_name'))) {
            $merge['father_name'] = trim(ArabicDigits::toLatin($this->input('father_name')));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'family_id' => ['sometimes', 'integer', 'exists:families,id'],
            'father_name' => ['required', 'string', 'max:255'],
            'death_date' => ['required', 'date'],
            'certificate_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('death_certificates', 'certificate_number')->ignore($this->certificateId()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'father_name.required' => 'اسم الوالد مطلوب.',
            'death_date.required' => 'تاريخ الوفاة مطلوب.',
            'certificate_number.required' => 'رقم الشهادة مطلوب.',
            'certificate_number.unique' => 'رقم شهادة الوفاة مستخدم من قبل.',
        ];
    }
}
