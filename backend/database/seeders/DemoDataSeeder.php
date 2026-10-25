<?php

namespace Database\Seeders;

use App\Enums\EducationStage;
use App\Enums\EligibilityStatus;
use App\Enums\FamilyCondition;
use App\Enums\Gender;
use App\Enums\Program;
use App\Models\Family;
use App\Models\Setting;
use Database\Factories\Concerns\BuildsEgyptianNationalId;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Development-only demo data. Never run this in production.
 */
class DemoDataSeeder extends Seeder
{
    use BuildsEgyptianNationalId;
    use WithoutModelEvents;

    /**
     * Seed roughly 30 demo families with children, ineligible cases and non-mother guardians.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Demo data seeder is blocked in production.');

            return;
        }

        Setting::setValues([
            'child_sponsorship_amount' => '350',
            'family_aid_amount_a' => '1500',
            'family_aid_amount_b' => '1000',
            'family_aid_amount_c' => '700',
        ]);

        $this->seedOrphanFamilies();
        $this->seedAidFamilies();

        $this->command?->info('Seeded 30 demo families with children.');
    }

    private function seedOrphanFamilies(): void
    {
        $certificateReasons = [
            'بلغت سن النهاية',
            'تم الزواج',
            'توقف عن الدراسة',
            'وفاة الطفل',
        ];

        for ($index = 1; $index <= 16; $index++) {
            $family = Family::factory()
                ->orphanSponsorship()
                ->create([
                    'mother_name' => 'أ/'.fake('ar_EG')->name(),
                    'family_condition' => fake()->randomElement(FamilyCondition::cases()),
                    'status' => $index <= 14 ? EligibilityStatus::Eligible : EligibilityStatus::Ineligible,
                    'is_guardian' => $index % 5 !== 0,
                ]);

            if ($index % 5 === 0) {
                $family->update([
                    'is_guardian' => false,
                    'guardian_name' => fake('ar_EG')->name(),
                    'guardian_national_id' => $this->fakeNationalId(),
                    'guardian_phone' => '01'.fake()->randomElement(['0', '1', '2', '5']).fake()->numerify('########'),
                ]);
            }

            $certificate = $family->deathCertificates()->create([
                'father_name' => fake('ar_EG')->name(),
                'death_date' => fake()->dateTimeBetween('-12 years', '-1 year')->format('Y-m-d'),
                'certificate_number' => 'D'.fake()->unique()->numerify('##########'),
            ]);

            $childrenCount = fake()->numberBetween(1, 4);

            for ($childIndex = 0; $childIndex < $childrenCount; $childIndex++) {
                $gender = fake()->randomElement(['male', 'female']);
                $birthDate = fake()->dateTimeBetween('-18 years', '-2 years')->format('Y-m-d');

                $isIneligible = $index % 4 === 0 && $childIndex === 0;

                $family->children()->create([
                    'death_certificate_id' => $certificate->id,
                    'name' => fake('ar_EG')->name(),
                    'national_id' => $this->fakeNationalId(
                        Gender::from($gender),
                        $birthDate
                    ),
                    'gender' => $gender,
                    'education_stage' => fake()->randomElement(EducationStage::cases()),
                    'status' => $isIneligible ? EligibilityStatus::Ineligible : EligibilityStatus::Eligible,
                    'status_reason' => $isIneligible ? fake()->randomElement($certificateReasons) : null,
                    'status_changed_at' => $isIneligible ? now() : null,
                    'birth_date' => $birthDate,
                ]);
            }
        }
    }

    private function seedAidFamilies(): void
    {
        for ($index = 1; $index <= 14; $index++) {
            $family = Family::factory()
                ->familyAid()
                ->create([
                    'program' => Program::FamilyAid,
                    'mother_name' => fake('ar_EG')->name(),
                    'family_condition' => $index <= 12
                        ? fake()->randomElement(FamilyCondition::cases())
                        : FamilyCondition::Critical,
                    'status' => $index <= 12 ? EligibilityStatus::Eligible : EligibilityStatus::Ineligible,
                    'pension_amount' => $index % 3 === 0 ? 0 : fake()->numberBetween(300, 900),
                    'notes' => $index % 6 === 0
                        ? 'مسنّ مسجّل ضمن برنامج مساعدة كبار السن.'
                        : null,
                ]);

            if ($index % 6 === 0) {
                $family->update([
                    'is_guardian' => false,
                    'guardian_name' => fake('ar_EG')->name(),
                    'guardian_national_id' => $this->fakeNationalId(),
                    'guardian_phone' => '01'.fake()->randomElement(['0', '1', '2', '5']).fake()->numerify('########'),
                ]);
            }

            if ($index % 3 === 0) {
                $certificate = $family->deathCertificates()->create([
                    'father_name' => fake('ar_EG')->name(),
                    'death_date' => fake()->dateTimeBetween('-10 years', '-1 year')->format('Y-m-d'),
                    'certificate_number' => 'D'.fake()->unique()->numerify('##########'),
                ]);

                $gender = fake()->randomElement(['male', 'female']);
                $birthDate = fake()->dateTimeBetween('-16 years', '-3 years')->format('Y-m-d');

                $family->children()->create([
                    'death_certificate_id' => $certificate->id,
                    'name' => fake('ar_EG')->name(),
                    'national_id' => $this->fakeNationalId(
                        Gender::from($gender),
                        $birthDate
                    ),
                    'gender' => $gender,
                    'education_stage' => fake()->randomElement(EducationStage::cases()),
                    'status' => EligibilityStatus::Eligible,
                    'birth_date' => $birthDate,
                ]);
            }
        }
    }
}
