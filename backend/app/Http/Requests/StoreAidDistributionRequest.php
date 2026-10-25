<?php

namespace App\Http\Requests;

use App\Enums\AidType;
use App\Enums\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAidDistributionRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'aid_type' => ['required', Rule::enum(AidType::class)],
            'item_name' => ['nullable', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:50'],
            'distribution_date' => ['required', 'date'],
            'default_quantity' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'family_ids' => ['sometimes', 'array', 'max:2000'],
            'family_ids.*' => ['integer', 'exists:families,id'],
            'select_all_eligible' => ['sometimes', 'boolean'],
            'program' => ['sometimes', Rule::enum(Program::class)],
            'allow_ineligible' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'عنوان العطاء مطلوب.',
            'aid_type.required' => 'نوع العطاء مطلوب.',
            'distribution_date.required' => 'تاريخ التوزيع مطلوب.',
            'default_quantity.required' => 'الكمية الافتراضية مطلوبة.',
            'item_name.required_if' => 'اسم الصنف مطلوب للعطاء العيني.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('aid_type') === AidType::InKind->value && blank($this->input('item_name'))) {
                $validator->errors()->add('item_name', 'اسم الصنف مطلوب للعطاء العيني.');
            }
        });

        $validator->after(function (Validator $validator) {
            $familyIds = $this->input('family_ids');
            $selectAll = (bool) $this->input('select_all_eligible', false);
            $hasSelection = is_array($familyIds) && $familyIds !== [];

            if (! $hasSelection && ! $selectAll) {
                $validator->errors()->add('family_ids', 'يجب اختيار أسر واحدة على الأقل أو تحديد "جميع الأسر المؤهلة".');
            }
        });
    }
}
