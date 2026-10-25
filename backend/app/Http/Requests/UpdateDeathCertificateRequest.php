<?php

namespace App\Http\Requests;

use App\Models\DeathCertificate;

class UpdateDeathCertificateRequest extends DeathCertificateRequest
{
    protected function certificateId(): ?int
    {
        $route = $this->route('death_certificate');

        if ($route instanceof DeathCertificate) {
            return $route->id;
        }

        return is_numeric($route) ? (int) $route : null;
    }
}
