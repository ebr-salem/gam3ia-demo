<?php

namespace App\Http\Requests;

use App\Enums\EducationStage;
use App\Enums\EligibilityStatus;
use App\Enums\FamilyCondition;
use App\Enums\Gender;
use App\Enums\Program;
use App\Rules\EgyptianNationalId;
use App\Rules\EgyptianPhone;
use App\Services\ArabicDigits;
use App\Services\NationalIdParser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class FamilyRequest extends FormRequest
{
    /**
     * The family being updated, or null when creating.
     */
    abstract protected function familyId(): ?int;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['national_id', 'guardian_national_id', 'phone', 'guardian_phone'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = ArabicDigits::normalize($this->input($field));
            }
        }

        foreach (['mother_name', 'guardian_name'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim(ArabicDigits::toLatin($this->input($field)));
            }
        }

        foreach (['pension_amount'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = ArabicDigits::normalize($this->input($field));
            }
        }

        $children = $this->input('children');

        if (is_array($children)) {
            foreach ($children as $index => $child) {
                if (! is_array($child)) {
                    continue;
                }

                foreach (['national_id'] as $field) {
                    if (is_string($child[$field] ?? null)) {
                        $children[$index][$field] = ArabicDigits::normalize($child[$field]);
                    }
                }

                foreach (['name', 'status_reason'] as $field) {
                    if (is_string($child[$field] ?? null)) {
                        $children[$index][$field] = ArabicDigits::toLatin($child[$field]);
                    }
                }
            }

            $merge['children'] = $children;
        }

        $certificates = $this->input('death_certificates');

        if (is_array($certificates)) {
            foreach ($certificates as $index => $certificate) {
                if (! is_array($certificate)) {
                    continue;
                }

                if (is_string($certificate['certificate_number'] ?? null)) {
                    $certificates[$index]['certificate_number'] = ArabicDigits::normalize($certificate['certificate_number']);
                }

                if (is_string($certificate['father_name'] ?? null)) {
                    $certificates[$index]['father_name'] = trim(ArabicDigits::toLatin($certificate['father_name']));
                }
            }

            $merge['death_certificates'] = $certificates;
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
        $rules = [
            'program' => ['required', Rule::enum(Program::class)],
            'mother_name' => ['required', 'string', 'max:255'],
            'national_id' => [
                'required',
                'string',
                new EgyptianNationalId,
                Rule::unique('families', 'national_id')->ignore($this->familyId()),
            ],
            'pension_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'family_condition' => ['required', Rule::enum(FamilyCondition::class)],
            'phone' => ['nullable', new EgyptianPhone],
            'is_guardian' => ['sometimes', 'boolean'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_national_id' => ['nullable', 'string', new EgyptianNationalId],
            'guardian_phone' => ['nullable', new EgyptianPhone],
            'status' => ['required', Rule::enum(EligibilityStatus::class)],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'death_certificates' => ['sometimes', 'array', 'max:20'],
            'children' => ['sometimes', 'array', 'max:50'],
        ];

        foreach (array_values($this->input('death_certificates', [])) as $index => $certificate) {
            $certificateId = is_array($certificate) && isset($certificate['id']) ? (int) $certificate['id'] : null;

            $rules["death_certificates.$index.father_name"] = ['required', 'string', 'max:255'];
            $rules["death_certificates.$index.death_date"] = ['required', 'date'];
            $rules["death_certificates.$index.certificate_number"] = [
                'required',
                'string',
                'max:255',
                Rule::unique('death_certificates', 'certificate_number')->ignore($certificateId),
            ];
        }

        foreach (array_values($this->input('children', [])) as $index => $child) {
            $childId = is_array($child) && isset($child['id']) ? (int) $child['id'] : null;

            $rules["children.$index.name"] = ['required', 'string', 'max:255'];
            $rules["children.$index.national_id"] = [
                'required',
                'string',
                new EgyptianNationalId,
                Rule::unique('children', 'national_id')->ignore($childId),
            ];
            $rules["children.$index.gender"] = ['required', Rule::enum(Gender::class)];
            $rules["children.$index.education_stage"] = ['required', Rule::enum(EducationStage::class)];
            $rules["children.$index.status"] = ['required', Rule::enum(EligibilityStatus::class)];
            $rules["children.$index.status_reason"] = ['nullable', 'string', 'max:1000'];
            $rules["children.$index.birth_date"] = ['required', 'date'];
            $rules["children.$index.death_certificate_id"] = ['nullable', 'integer', 'exists:death_certificates,id'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'program.required' => 'البرنامج مطلوب.',
            'mother_name.required' => 'اسم الأم مطلوب.',
            'national_id.required' => 'رقم الأم القومي مطلوب.',
            'family_condition.required' => 'حالة الأسرة مطلوبة.',
            'status.required' => 'حالة الأسرة مطلوبة.',
            'guardian_name.required_if' => 'اسم الوصي مطلوب عندما لا تكون الأم هي الوصي.',
            'death_certificates.array' => 'بيانات شهادات الوفاة غير صحيحة.',
            'children.array' => 'بيانات الأولاد غير صحيحة.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $isGuardian = $this->input('is_guardian', true);

            if ($isGuardian === false || $isGuardian === 0 || $isGuardian === '0' || $isGuardian === 'false') {
                if (blank($this->input('guardian_name'))) {
                    $validator->errors()->add('guardian_name', 'اسم الوصي مطلوب عندما لا تكون الأم هي الوصي.');
                }
            }
        });

        $validator->after(function (Validator $validator) {
            foreach (array_values($this->input('children', [])) as $index => $child) {
                if (! is_array($child)) {
                    continue;
                }

                $nationalId = $child['national_id'] ?? null;

                if (! is_string($nationalId)) {
                    continue;
                }

                $parsed = NationalIdParser::parse($nationalId);

                if ($parsed === null) {
                    continue;
                }

                $gender = $child['gender'] ?? null;

                if (filled($gender) && $gender !== $parsed['gender']) {
                    $validator->errors()->add("children.$index.gender", 'النوع المحدد لا يطابق الرقم القومي.');
                }

                $birthDate = $child['birth_date'] ?? null;

                if (filled($birthDate) && (string) $birthDate !== $parsed['birth_date']) {
                    $validator->errors()->add("children.$index.birth_date", 'تاريخ الميلاد المحدد لا يطابق الرقم القومي.');
                }

                if (($child['status'] ?? null) === EligibilityStatus::Ineligible->value && blank($child['status_reason'] ?? null)) {
                    $validator->errors()->add("children.$index.status_reason", 'سبب تغيير الحالة إلى غير مؤهل مطلوب.');
                }
            }
        });
    }
}
