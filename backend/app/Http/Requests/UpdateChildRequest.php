<?php

namespace App\Http\Requests;

use App\Models\Child;

class UpdateChildRequest extends ChildRequest
{
    protected function childId(): ?int
    {
        $route = $this->route('child');

        if ($route instanceof Child) {
            return $route->id;
        }

        return is_numeric($route) ? (int) $route : null;
    }
}
