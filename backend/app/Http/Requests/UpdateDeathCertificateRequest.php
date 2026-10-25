<?php

namespace App\Http\Requests;

class UpdateDeathCertificateRequest extends DeathCertificateRequest
{
    protected function certificateId(): ?int
    {
        $id = $this->route('death_certificate');

        return $id === null ? null : (int) $id;
    }
}
