<?php

namespace Database\Factories;

use App\Enums\AidType;
use App\Enums\SheetStatus;
use App\Models\AidDistribution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AidDistribution>
 */
class AidDistributionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $aidType = fake()->randomElement(AidType::cases());

        return [
            'title' => 'عطاء '.fake()->randomElement(['رمضان', 'الأضحى', 'الشتاء', 'المدارس']),
            'aid_type' => $aidType,
            'item_name' => $aidType === AidType::InKind ? fake()->randomElement(['كرتونة غذائية', 'كيس سكر', 'دفء']) : null,
            'unit' => $aidType === AidType::InKind ? fake()->randomElement(['كرتونة', 'كيس', 'قطعة']) : null,
            'distribution_date' => fake()->dateTimeBetween('now', '+2 months')->format('Y-m-d'),
            'default_quantity' => $aidType === AidType::InKind ? '1.00' : '200.00',
            'status' => SheetStatus::Draft,
            'created_by' => User::factory(),
            'notes' => null,
        ];
    }
}
