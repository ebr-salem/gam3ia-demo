<?php

namespace App\Http\Requests;

class StoreUserRequest extends UserRequest
{
    protected function userId(): ?int
    {
        return null;
    }
}
