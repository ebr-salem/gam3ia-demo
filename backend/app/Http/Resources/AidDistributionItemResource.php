<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AidDistributionItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'distribution_id' => $this->distribution_id,
            'family_id' => $this->family_id,
            'serial' => $this->serial,
            'guardian_name' => $this->guardian_name,
            'quantity' => $this->quantity,
            'family' => new FamilyResource($this->whenLoaded('family')),
        ];
    }
}
