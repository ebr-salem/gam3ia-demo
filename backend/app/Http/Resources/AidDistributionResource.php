<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AidDistributionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'aid_type' => $this->aid_type->value,
            'aid_type_label' => $this->aid_type->label(),
            'item_name' => $this->item_name,
            'unit' => $this->unit,
            'distribution_date' => $this->distribution_date?->format('Y-m-d'),
            'default_quantity' => $this->default_quantity,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'creator_name' => $this->whenLoaded('creator', fn (): string => $this->creator->name),
            'items' => AidDistributionItemResource::collection($this->whenLoaded('items')),
            'items_count' => $this->when(
                $this->relationLoaded('items') || isset($this->resource->items_count),
                fn (): int => $this->relationLoaded('items') ? $this->items->count() : (int) $this->resource->items_count,
            ),
            'total_quantity' => $this->when(
                $this->relationLoaded('items'),
                fn (): string => number_format((float) $this->items->sum('quantity'), 2, '.', ''),
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
