<?php

namespace Database\Factories;

use App\Enums\EducationStage;
use App\Enums\EligibilityStatus;
use App\Enums\Gender;
use App\Models\Child;
use App\Models\Family;
use Database\Factories\Concerns\BuildsEgyptianNationalId;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Child>
 */
class ChildFactory extends Factory
{
    use BuildsEgyptianNationalId;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gender = fake()->randomElement(Gender::cases());
        $birthDate = fake()->dateTimeBetween('-20 years', '-1 year')->format('Y-m-d');

        return [
            'family_id' => Family::factory(),
            'death_certificate_id' => null,
            'name' => fake('ar_EG')->name(),
            'national_id' => $this->fakeNationalId($gender, $birthDate),
            'gender' => $gender,
            'education_stage' => fake()->randomElement(EducationStage::cases()),
            'status' => EligibilityStatus::Eligible,
            'status_reason' => null,
            'status_changed_at' => null,
            'status_changed_by' => null,
            'birth_date' => $birthDate,
        ];
    }

    public function ineligible(string $reason = 'وصلت إلى سن النهاية'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EligibilityStatus::Ineligible,
            'status_reason' => $reason,
            'status_changed_at' => now(),
        ]);
    }
}
