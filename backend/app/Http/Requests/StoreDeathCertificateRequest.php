<?php

namespace App\Http\Requests;

class StoreDeathCertificateRequest extends DeathCertificateRequest
{
    protected function certificateId(): ?int
    {
        return null;
    }
}
