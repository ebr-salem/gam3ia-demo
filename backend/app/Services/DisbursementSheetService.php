<?php

namespace App\Services;

use App\Enums\EligibilityStatus;
use App\Enums\Program;
use App\Enums\SheetStatus;
use App\Models\DisbursementSheet;
use App\Models\DisbursementSheetItem;
use App\Models\Family;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisbursementSheetService
{
    public function __construct(private readonly DisbursementCalculator $calculator) {}

    /**
     * Generate a draft disbursement sheet for one program and one month.
     *
     * @return array{sheet: DisbursementSheet, skipped: int}
     *
     * @throws ValidationException
     */
    public function generate(Program $program, int $month, int $year, User $user): array
    {
        return DB::transaction(function () use ($program, $month, $year, $user): array {
            $duplicate = DisbursementSheet::query()
                ->where('program', $program->value)
                ->where('month', $month)
                ->where('year', $year)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'month' => sprintf(
                        'يوجد كشف صرف بالفعل لبرنامج "%s" عن شهر %s %d.',
                        $program->label(),
                        ArabicDate::monthName($month),
                        $year,
                    ),
                ]);
            }

            $sheet = DisbursementSheet::create([
                'program' => $program,
                'month' => $month,
                'year' => $year,
                'disbursement_date' => Carbon::create($year, $month, 1)->endOfMonth()->toDateString(),
                'status' => SheetStatus::Draft,
                'created_by' => $user->id,
            ]);

            $families = Family::query()
                ->where('program', $program->value)
                ->where('status', EligibilityStatus::Eligible->value)
                ->with(['children' => fn ($query) => $query->where('status', EligibilityStatus::Eligible->value)])
                ->orderBy('mother_name')
                ->get();

            $rows = [];
            $skipped = 0;
            $serial = 1;
            $now = now();

            foreach ($families as $family) {
                $calculation = $this->calculator->calculate($family);

                if ((float) $calculation['amount'] <= 0) {
                    $skipped++;

                    continue;
                }

                $rows[] = [
                    'sheet_id' => $sheet->id,
                    'family_id' => $family->id,
                    'serial' => $serial++,
                    'guardian_name' => $family->guardian_display_name,
                    'children_count' => $calculation['children_count'],
                    'amount' => $calculation['amount'],
                    'amount_in_words' => ArabicNumberToWords::convert($calculation['amount']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                DisbursementSheetItem::query()->insert($rows);
            }

            return [
                'sheet' => $sheet->load('items'),
                'skipped' => $skipped,
            ];
        });
    }
}
