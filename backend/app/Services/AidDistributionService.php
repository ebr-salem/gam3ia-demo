<?php

namespace App\Services;

use App\Enums\EligibilityStatus;
use App\Enums\SheetStatus;
use App\Models\AidDistribution;
use App\Models\AidDistributionItem;
use App\Models\Family;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AidDistributionService
{
    /**
     * Create a seasonal aid sheet with a manual selection or all eligible families.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(array $data, User $user): AidDistribution
    {
        return DB::transaction(function () use ($data, $user): AidDistribution {
            $allowIneligible = (bool) ($data['allow_ineligible'] ?? false);
            $selectAll = (bool) ($data['select_all_eligible'] ?? false);

            $families = $selectAll
                ? $this->eligibleFamilies($data['program'] ?? null)
                : $this->selectedFamilies($data['family_ids'] ?? [], $allowIneligible);

            $distribution = AidDistribution::create([
                'title' => $data['title'],
                'aid_type' => $data['aid_type'],
                'item_name' => $data['item_name'] ?? null,
                'unit' => $data['unit'] ?? null,
                'distribution_date' => $data['distribution_date'],
                'default_quantity' => $data['default_quantity'],
                'status' => SheetStatus::Draft,
                'created_by' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $rows = [];
            $serial = 1;
            $now = now();

            foreach ($families as $family) {
                $rows[] = [
                    'distribution_id' => $distribution->id,
                    'family_id' => $family->id,
                    'serial' => $serial++,
                    'guardian_name' => $family->guardian_display_name,
                    'quantity' => $data['default_quantity'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                AidDistributionItem::query()->insert($rows);
            }

            return $distribution->load('items');
        });
    }

    /**
     * Add a single family to a draft aid sheet.
     *
     * @throws ValidationException
     */
    public function addItem(AidDistribution $distribution, Family $family, string $quantity): AidDistributionItem
    {
        return DB::transaction(function () use ($distribution, $family, $quantity): AidDistributionItem {
            if (! $distribution->isDraft()) {
                throw ValidationException::withMessages([
                    'family_id' => 'لا يمكن تعديل كشف عطاء معتمد.',
                ]);
            }

            if (! $family->isEligible()) {
                throw ValidationException::withMessages([
                    'family_id' => 'لا يمكن إضافة أسرة غير مؤهلة إلى كشف العطاء.',
                ]);
            }

            $exists = $distribution->items()->where('family_id', $family->id)->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'family_id' => 'الأسرة مضافة بالفعل إلى هذا الكشف.',
                ]);
            }

            $nextSerial = (int) ($distribution->items()->max('serial') ?? 0) + 1;

            return AidDistributionItem::create([
                'distribution_id' => $distribution->id,
                'family_id' => $family->id,
                'serial' => $nextSerial,
                'guardian_name' => $family->guardian_display_name,
                'quantity' => $quantity,
            ]);
        });
    }

    /**
     * @param  array<int, int|string>  $familyIds
     * @return Collection<int, Family>
     *
     * @throws ValidationException
     */
    private function selectedFamilies(array $familyIds, bool $allowIneligible): Collection
    {
        $families = Family::query()
            ->whereIn('id', $familyIds)
            ->orderBy('mother_name')
            ->get();

        if (! $allowIneligible) {
            $ineligibleCount = $families->filter(fn (Family $family): bool => ! $family->isEligible())->count();

            if ($ineligibleCount > 0) {
                throw ValidationException::withMessages([
                    'family_ids' => sprintf('يوجد %d أسرة غير مؤهلة في الاختيار. أزلها أو فعّل خيار السماح بالأسر غير المؤهلة.', $ineligibleCount),
                ]);
            }
        }

        return $families;
    }

    /**
     * @return Collection<int, Family>
     */
    private function eligibleFamilies(?string $program): Collection
    {
        return Family::query()
            ->where('status', EligibilityStatus::Eligible->value)
            ->when(filled($program), fn ($query) => $query->where('program', $program))
            ->orderBy('mother_name')
            ->get();
    }
}
