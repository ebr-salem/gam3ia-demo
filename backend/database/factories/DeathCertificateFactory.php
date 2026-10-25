<?php

namespace Database\Factories;

use App\Models\DeathCertificate;
use App\Models\Family;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeathCertificate>
 */
class DeathCertificateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'father_name' => fake('ar_EG')->name(),
            'death_date' => fake()->dateTimeBetween('-15 years', '-1 year')->format('Y-m-d'),
            'certificate_number' => 'D'.fake()->unique()->numerify('##########'),
        ];
    }
}
