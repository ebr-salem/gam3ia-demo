<?php

namespace App\Http\Requests;

class StoreFamilyRequest extends FamilyRequest
{
    protected function familyId(): ?int
    {
        return null;
    }
}
