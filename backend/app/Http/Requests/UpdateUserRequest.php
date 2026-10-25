<?php

namespace App\Http\Requests;

class UpdateUserRequest extends UserRequest
{
    protected function userId(): ?int
    {
        $id = $this->route('user');

        return $id === null ? null : (int) $id;
    }
}
