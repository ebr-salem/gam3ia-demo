<?php

namespace Database\Factories;

use App\Enums\Program;
use App\Enums\SheetStatus;
use App\Models\DisbursementSheet;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DisbursementSheet>
 */
class DisbursementSheetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $month = fake()->numberBetween(1, 12);
        $year = (int) now()->year;

        return [
            'program' => fake()->randomElement(Program::cases()),
            'month' => $month,
            'year' => $year,
            'disbursement_date' => Carbon::create($year, $month, 1)->endOfMonth()->toDateString(),
            'status' => SheetStatus::Draft,
            'created_by' => User::factory(),
            'finalized_at' => null,
            'notes' => null,
        ];
    }
}
