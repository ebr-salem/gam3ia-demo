<?php

namespace App\Http\Requests;

use App\Models\User;

class UpdateUserRequest extends UserRequest
{
    protected function userId(): ?int
    {
        $route = $this->route('user');

        if ($route instanceof User) {
            return $route->id;
        }

        return is_numeric($route) ? (int) $route : null;
    }
}
