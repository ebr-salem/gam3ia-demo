<?php

namespace App\Http\Requests;

class StoreChildRequest extends ChildRequest
{
    protected function childId(): ?int
    {
        return null;
    }
}
