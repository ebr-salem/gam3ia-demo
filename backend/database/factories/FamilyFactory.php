<?php

namespace Database\Factories;

use App\Enums\EligibilityStatus;
use App\Enums\FamilyCondition;
use App\Enums\Program;
use App\Models\Family;
use Database\Factories\Concerns\BuildsEgyptianNationalId;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Family>
 */
class FamilyFactory extends Factory
{
    use BuildsEgyptianNationalId;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'program' => fake()->randomElement(Program::cases()),
            'mother_name' => fake('ar_EG')->name(),
            'national_id' => $this->fakeNationalId(),
            'pension_amount' => fake()->randomElement([0, 300, 500, 750, 1000]),
            'family_condition' => fake()->randomElement(FamilyCondition::cases()),
            'phone' => '01'.fake()->randomElement(['0', '1', '2', '5']).fake()->numerify('########'),
            'is_guardian' => true,
            'guardian_name' => null,
            'guardian_national_id' => null,
            'guardian_phone' => null,
            'status' => EligibilityStatus::Eligible,
            'address' => fake('ar_EG')->address(),
            'notes' => null,
        ];
    }

    public function withOtherGuardian(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_guardian' => false,
            'guardian_name' => fake('ar_EG')->name(),
            'guardian_national_id' => $this->fakeNationalId(),
            'guardian_phone' => '01'.fake()->randomElement(['0', '1', '2', '5']).fake()->numerify('########'),
        ]);
    }

    public function ineligible(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EligibilityStatus::Ineligible,
        ]);
    }

    public function orphanSponsorship(): static
    {
        return $this->state(fn (array $attributes) => [
            'program' => Program::OrphanSponsorship,
        ]);
    }

    public function familyAid(): static
    {
        return $this->state(fn (array $attributes) => [
            'program' => Program::FamilyAid,
        ]);
    }
}
