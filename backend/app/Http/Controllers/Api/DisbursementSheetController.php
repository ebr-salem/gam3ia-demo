<?php

namespace App\Http\Controllers\Api;

use App\Enums\Program;
use App\Enums\SheetStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDisbursementSheetRequest;
use App\Http\Requests\UpdateDisbursementSheetRequest;
use App\Http\Requests\UpdateSheetItemRequest;
use App\Http\Resources\DisbursementSheetItemResource;
use App\Http\Resources\DisbursementSheetResource;
use App\Models\DisbursementSheet;
use App\Models\DisbursementSheetItem;
use App\Services\ArabicNumberToWords;
use App\Services\DisbursementSheetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisbursementSheetController extends Controller
{
    public function __construct(private readonly DisbursementSheetService $sheets) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $query = DisbursementSheet::query()->withCount('items')->with('creator');

        if ($request->filled('program')) {
            $query->where('program', $request->input('program'));
        }

        if ($request->filled('year')) {
            $query->where('year', $request->input('year'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return DisbursementSheetResource::collection(
            $query->orderByDesc('year')->orderByDesc('month')->paginate($perPage)
        );
    }

    public function store(StoreDisbursementSheetRequest $request): JsonResponse
    {
        $this->authorize('create', DisbursementSheet::class);

        $validated = $request->validated();

        $result = $this->sheets->generate(
            Program::from($validated['program']),
            (int) $validated['month'],
            (int) $validated['year'],
            $request->user()
        );

        return response()->json([
            'sheet' => new DisbursementSheetResource($result['sheet']->load('creator')),
            'skipped' => $result['skipped'],
            'message' => $result['skipped'] > 0
                ? sprintf('تم إنشاء الكشف بنجاح، وتم استبعاد %d أسرة لم يكن لها مبلغ.', $result['skipped'])
                : 'تم إنشاء كشف الصرف بنجاح.',
        ], 201);
    }

    public function show(DisbursementSheet $sheet): DisbursementSheetResource
    {
        $this->authorize('view', $sheet);

        return new DisbursementSheetResource($sheet->load(['items', 'creator']));
    }

    public function update(UpdateDisbursementSheetRequest $request, DisbursementSheet $sheet): DisbursementSheetResource
    {
        $this->authorize('update', $sheet);

        $sheet->update($request->validated());

        return new DisbursementSheetResource($sheet->load(['items', 'creator']));
    }

    public function updateItem(UpdateSheetItemRequest $request, DisbursementSheet $sheet, DisbursementSheetItem $item): DisbursementSheetItemResource
    {
        $this->authorize('update', $sheet);

        $this->assertSameSheet($sheet, $item);

        $amount = $request->validated('amount');

        $item->update([
            'amount' => $amount,
            'amount_in_words' => ArabicNumberToWords::convert($amount),
        ]);

        return new DisbursementSheetItemResource($item->refresh());
    }

    public function destroyItem(DisbursementSheet $sheet, DisbursementSheetItem $item): Response
    {
        $this->authorize('update', $sheet);

        $this->assertSameSheet($sheet, $item);

        DB::transaction(function () use ($sheet, $item) {
            $item->delete();

            $sheet->items()->get()->each(function (DisbursementSheetItem $remaining, int $index) {
                $newSerial = $index + 1;

                if ($remaining->serial !== $newSerial) {
                    $remaining->update(['serial' => $newSerial]);
                }
            });
        });

        return response()->noContent();
    }

    public function finalize(DisbursementSheet $sheet): DisbursementSheetResource
    {
        $this->authorize('finalize', $sheet);

        $sheet->update([
            'status' => SheetStatus::Finalized,
            'finalized_at' => now(),
        ]);

        return new DisbursementSheetResource($sheet->load(['items', 'creator']));
    }

    public function destroy(DisbursementSheet $sheet): Response
    {
        $this->authorize('delete', $sheet);

        $sheet->delete();

        return response()->noContent();
    }

    private function assertSameSheet(DisbursementSheet $sheet, DisbursementSheetItem $item): void
    {
        if ($item->sheet_id !== $sheet->id) {
            throw ValidationException::withMessages([
                'item' => 'السطر المحدد لا ينتمي إلى هذا الكشف.',
            ]);
        }
    }
}
