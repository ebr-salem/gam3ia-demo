<?php

namespace App\Http\Requests;

use App\Models\Family;

class UpdateFamilyRequest extends FamilyRequest
{
    protected function familyId(): ?int
    {
        $route = $this->route('family');

        if ($route instanceof Family) {
            return $route->id;
        }

        return is_numeric($route) ? (int) $route : null;
    }
}
