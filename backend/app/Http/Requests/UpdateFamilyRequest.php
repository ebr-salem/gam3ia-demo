<?php

namespace App\Http\Requests;

class UpdateFamilyRequest extends FamilyRequest
{
    protected function familyId(): ?int
    {
        $id = $this->route('family');

        return $id === null ? null : (int) $id;
    }
}
