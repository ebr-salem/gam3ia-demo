<?php

namespace App\Http\Requests;

use App\Enums\EducationStage;
use App\Enums\EligibilityStatus;
use App\Enums\Gender;
use App\Rules\EgyptianNationalId;
use App\Services\ArabicDigits;
use App\Services\NationalIdParser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class ChildRequest extends FormRequest
{
    /**
     * The child being updated, or null when creating.
     */
    abstract protected function childId(): ?int;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['name', 'status_reason'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = ArabicDigits::toLatin($this->input($field));
            }
        }

        if (is_string($this->input('national_id'))) {
            $merge['national_id'] = ArabicDigits::normalize($this->input('national_id'));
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
            'name' => ['required', 'string', 'max:255'],
            'national_id' => [
                'required',
                'string',
                new EgyptianNationalId,
                Rule::unique('children', 'national_id')->ignore($this->childId()),
            ],
            'gender' => ['required', Rule::enum(Gender::class)],
            'education_stage' => ['required', Rule::enum(EducationStage::class)],
            'status' => ['required', Rule::enum(EligibilityStatus::class)],
            'status_reason' => ['nullable', 'string', 'max:1000'],
            'birth_date' => ['required', 'date'],
            'death_certificate_id' => ['nullable', 'integer', 'exists:death_certificates,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'اسم الطفل مطلوب.',
            'national_id.required' => 'رقم الطفل القومي مطلوب.',
            'gender.required' => 'النوع مطلوب.',
            'education_stage.required' => 'المرحلة التعليمية مطلوبة.',
            'status.required' => 'حالة الطفل مطلوبة.',
            'birth_date.required' => 'تاريخ الميلاد مطلوب.',
            'status_reason.required_if' => 'سبب تغيير الحالة إلى غير مؤهل مطلوب.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! is_string($this->input('status')) || $this->input('status') !== EligibilityStatus::Ineligible->value) {
                return;
            }

            if (blank($this->input('status_reason'))) {
                $validator->errors()->add('status_reason', 'سبب تغيير الحالة إلى غير مؤهل مطلوب.');
            }
        });

        $validator->after(function (Validator $validator) {
            $nationalId = $this->input('national_id');

            if (! is_string($nationalId)) {
                return;
            }

            $parsed = NationalIdParser::parse($nationalId);

            if ($parsed === null) {
                return;
            }

            $gender = $this->input('gender');

            if (filled($gender) && $gender !== $parsed['gender']) {
                $validator->errors()->add('gender', 'النوع المحدد لا يطابق الرقم القومي.');
            }

            $birthDate = $this->input('birth_date');

            if (filled($birthDate) && (string) $birthDate !== $parsed['birth_date']) {
                $validator->errors()->add('birth_date', 'تاريخ الميلاد المحدد لا يطابق الرقم القومي.');
            }
        });
    }
}
