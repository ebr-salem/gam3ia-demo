<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DisbursementSheetItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sheet_id' => $this->sheet_id,
            'family_id' => $this->family_id,
            'serial' => $this->serial,
            'guardian_name' => $this->guardian_name,
            'children_count' => $this->children_count,
            'amount' => $this->amount,
            'amount_in_words' => $this->amount_in_words,
            'family' => new FamilyResource($this->whenLoaded('family')),
        ];
    }
}
