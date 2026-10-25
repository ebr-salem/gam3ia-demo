<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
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
            'child_sponsorship_amount' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'family_aid_amount_a' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'family_aid_amount_b' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'family_aid_amount_c' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'child_sponsorship_amount.required' => 'قيمة كفالة الطفل الشهرية مطلوبة.',
            'family_aid_amount_a.required' => 'قيمة مساعدة الأسرة الحالة (A) مطلوبة.',
            'family_aid_amount_b.required' => 'قيمة مساعدة الأسرة الحالة (B) مطلوبة.',
            'family_aid_amount_c.required' => 'قيمة مساعدة الأسرة الحالة (C) مطلوبة.',
        ];
    }
}
