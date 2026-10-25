<?php

namespace App\Services;

use App\Models\Family;
use App\Models\Setting;

class DisbursementCalculator
{
    /**
     * Calculate the monthly disbursement for a family.
     *
     * Amount = (eligible children × child sponsorship amount)
     *        + monthly aid amount by family condition (A / B / C)
     *
     * @return array{children_count: int, amount: string}
     */
    public function calculate(Family $family): array
    {
        $settings = Setting::values();

        $sponsorshipAmount = (float) ($settings['child_sponsorship_amount'] ?? 0);
        $aidAmount = (float) ($settings[$family->family_condition->settingsKey()] ?? 0);

        $childrenCount = $family->relationLoaded('children')
            ? $family->eligible_children_count
            : $family->eligibleChildren()->count();

        $amount = $childrenCount * $sponsorshipAmount + $aidAmount;

        return [
            'children_count' => $childrenCount,
            'amount' => number_format($amount, 2, '.', ''),
        ];
    }
}
