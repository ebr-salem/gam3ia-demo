<?php

namespace App\Http\Controllers\Api;

use App\Enums\SheetStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAidDistributionRequest;
use App\Http\Requests\StoreAidItemRequest;
use App\Http\Requests\UpdateAidItemRequest;
use App\Http\Resources\AidDistributionItemResource;
use App\Http\Resources\AidDistributionResource;
use App\Models\AidDistribution;
use App\Models\AidDistributionItem;
use App\Models\Family;
use App\Services\AidDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AidDistributionController extends Controller
{
    public function __construct(private readonly AidDistributionService $distributions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $query = AidDistribution::query()->withCount('items')->with('creator');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('aid_type')) {
            $query->where('aid_type', $request->input('aid_type'));
        }

        return AidDistributionResource::collection(
            $query->orderByDesc('distribution_date')->paginate($perPage)
        );
    }

    public function store(StoreAidDistributionRequest $request): JsonResponse
    {
        $this->authorize('create', AidDistribution::class);

        $distribution = $this->distributions->create($request->validated(), $request->user());

        return response()->json([
            'distribution' => new AidDistributionResource($distribution->load('creator')),
            'message' => sprintf('تم إنشاء كشف العطاء "%s" وتحديث %d أسرة.', $distribution->title, $distribution->items_count ?? $distribution->items()->count()),
        ], 201);
    }

    public function show(AidDistribution $distribution): AidDistributionResource
    {
        $this->authorize('view', $distribution);

        return new AidDistributionResource($distribution->load(['items', 'creator']));
    }

    public function updateItem(UpdateAidItemRequest $request, AidDistribution $distribution, AidDistributionItem $item): AidDistributionItemResource
    {
        $this->authorize('update', $distribution);

        $this->assertSameDistribution($distribution, $item);

        $item->update(['quantity' => $request->validated('quantity')]);

        return new AidDistributionItemResource($item->refresh());
    }

    public function storeItem(StoreAidItemRequest $request, AidDistribution $distribution): JsonResponse
    {
        $this->authorize('update', $distribution);

        $family = Family::query()->findOrFail($request->validated('family_id'));

        $item = $this->distributions->addItem(
            $distribution,
            $family,
            (string) ($request->input('quantity') ?? $distribution->default_quantity)
        );

        return response()->json([
            'item' => new AidDistributionItemResource($item),
            'message' => 'تمت إضافة الأسرة إلى الكشف.',
        ], 201);
    }

    public function destroyItem(AidDistribution $distribution, AidDistributionItem $item): Response
    {
        $this->authorize('update', $distribution);

        $this->assertSameDistribution($distribution, $item);

        DB::transaction(function () use ($distribution, $item) {
            $item->delete();

            $distribution->items()->get()->each(function (AidDistributionItem $remaining, int $index) {
                $newSerial = $index + 1;

                if ($remaining->serial !== $newSerial) {
                    $remaining->update(['serial' => $newSerial]);
                }
            });
        });

        return response()->noContent();
    }

    public function finalize(AidDistribution $distribution): AidDistributionResource
    {
        $this->authorize('finalize', $distribution);

        $distribution->update([
            'status' => SheetStatus::Finalized,
        ]);

        return new AidDistributionResource($distribution->load(['items', 'creator']));
    }

    public function destroy(AidDistribution $distribution): Response
    {
        $this->authorize('delete', $distribution);

        $distribution->delete();

        return response()->noContent();
    }

    private function assertSameDistribution(AidDistribution $distribution, AidDistributionItem $item): void
    {
        if ($item->distribution_id !== $distribution->id) {
            throw ValidationException::withMessages([
                'item' => 'السطر المحدد لا ينتمي إلى هذا الكشف.',
            ]);
        }
    }
}
