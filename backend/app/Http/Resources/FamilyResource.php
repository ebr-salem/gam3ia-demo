<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FamilyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'program' => $this->program->value,
            'program_label' => $this->program->label(),
            'mother_name' => $this->mother_name,
            'national_id' => $this->national_id,
            'pension_amount' => $this->pension_amount,
            'family_condition' => $this->family_condition->value,
            'family_condition_label' => $this->family_condition->label(),
            'phone' => $this->phone,
            'is_guardian' => $this->is_guardian,
            'guardian_name' => $this->guardian_name,
            'guardian_national_id' => $this->guardian_national_id,
            'guardian_phone' => $this->guardian_phone,
            'guardian_display_name' => $this->guardian_display_name,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'address' => $this->address,
            'notes' => $this->notes,
            'children_total' => $this->when(
                $this->relationLoaded('children') || isset($this->resource->children_total),
                fn (): int => $this->relationLoaded('children')
                    ? $this->children->count()
                    : (int) $this->resource->children_total,
            ),
            'eligible_children_count' => $this->when(
                $this->relationLoaded('children') || isset($this->resource->eligible_children_total),
                fn (): int => $this->relationLoaded('children')
                    ? $this->eligible_children_count
                    : (int) $this->resource->eligible_children_total,
            ),
            'children' => ChildResource::collection($this->whenLoaded('children')),
            'death_certificates' => DeathCertificateResource::collection($this->whenLoaded('deathCertificates')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),
        ];
    }
}
