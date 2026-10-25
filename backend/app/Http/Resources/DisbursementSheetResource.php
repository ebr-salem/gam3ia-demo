<?php

namespace App\Http\Resources;

use App\Services\ArabicDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DisbursementSheetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $items = $this->whenLoaded('items');

        return [
            'id' => $this->id,
            'program' => $this->program->value,
            'program_label' => $this->program->label(),
            'month' => $this->month,
            'month_label' => ArabicDate::monthName($this->month),
            'year' => $this->year,
            'disbursement_date' => $this->disbursement_date?->format('Y-m-d'),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'notes' => $this->notes,
            'finalized_at' => $this->finalized_at?->toISOString(),
            'created_by' => $this->created_by,
            'creator_name' => $this->whenLoaded('creator', fn (): string => $this->creator->name),
            'items' => DisbursementSheetItemResource::collection($items),
            'items_count' => $this->when(
                $this->relationLoaded('items') || isset($this->resource->items_count),
                fn (): int => $this->relationLoaded('items') ? $this->items->count() : (int) $this->resource->items_count,
            ),
            'total_children' => $this->when(
                $this->relationLoaded('items'),
                fn (): int => (int) $this->items->sum('children_count'),
            ),
            'total_amount' => $this->when(
                $this->relationLoaded('items'),
                fn (): string => number_format((float) $this->items->sum('amount'), 2, '.', ''),
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
