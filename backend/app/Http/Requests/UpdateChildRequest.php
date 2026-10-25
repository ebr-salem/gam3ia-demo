<?php

namespace App\Http\Requests;

class UpdateChildRequest extends ChildRequest
{
    protected function childId(): ?int
    {
        $id = $this->route('child');

        return $id === null ? null : (int) $id;
    }
}
