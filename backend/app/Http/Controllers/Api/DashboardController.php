<?php

namespace App\Http\Controllers\Api;

use App\Enums\EligibilityStatus;
use App\Enums\Program;
use App\Http\Controllers\Controller;
use App\Http\Resources\AidDistributionResource;
use App\Http\Resources\DisbursementSheetResource;
use App\Models\AidDistribution;
use App\Models\Child;
use App\Models\DisbursementSheet;
use App\Models\Family;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $familiesByProgram = Family::query()
            ->selectRaw('program, status, count(*) as total')
            ->groupBy('program', 'status')
            ->get()
            ->groupBy('program');

        $programStats = [];

        foreach (Program::cases() as $program) {
            $rows = $familiesByProgram->get($program->value, collect());

            $programStats[$program->value] = [
                'label' => $program->label(),
                'families_total' => (int) $rows->sum('total'),
                'families_eligible' => (int) $rows->where('status', EligibilityStatus::Eligible->value)->sum('total'),
                'families_ineligible' => (int) $rows->where('status', EligibilityStatus::Ineligible->value)->sum('total'),
            ];
        }

        $childrenStats = [
            'total' => (int) Child::query()->count(),
            'eligible' => (int) Child::query()->where('status', EligibilityStatus::Eligible->value)->count(),
            'ineligible' => (int) Child::query()->where('status', EligibilityStatus::Ineligible->value)->count(),
        ];

        $familiesTotal = Family::query()->count();
        $familiesEligible = Family::query()->where('status', EligibilityStatus::Eligible->value)->count();

        $latestSheets = DisbursementSheet::query()
            ->withCount('items')
            ->latest('id')
            ->limit(5)
            ->get();

        $latestAidDistributions = AidDistribution::query()
            ->withCount('items')
            ->latest('id')
            ->limit(5)
            ->get();

        return response()->json([
            'families' => [
                'total' => (int) $familiesTotal,
                'eligible' => (int) $familiesEligible,
                'ineligible' => (int) $familiesTotal - (int) $familiesEligible,
            ],
            'children' => $childrenStats,
            'programs' => $programStats,
            'users' => [
                'total' => (int) User::query()->count(),
                'active' => (int) User::query()->where('is_active', true)->count(),
            ],
            'latest_sheets' => DisbursementSheetResource::collection($latestSheets),
            'latest_aid_distributions' => AidDistributionResource::collection($latestAidDistributions),
        ]);
    }
}
