<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChildResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'family_id' => $this->family_id,
            'death_certificate_id' => $this->death_certificate_id,
            'name' => $this->name,
            'national_id' => $this->national_id,
            'gender' => $this->gender->value,
            'gender_label' => $this->gender->label(),
            'education_stage' => $this->education_stage->value,
            'education_stage_label' => $this->education_stage->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_reason' => $this->status_reason,
            'status_changed_at' => $this->status_changed_at?->toISOString(),
            'status_changed_by' => $this->status_changed_by,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
