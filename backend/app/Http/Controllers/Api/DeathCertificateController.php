<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateDeathCertificateRequest;
use App\Http\Resources\DeathCertificateResource;
use App\Models\DeathCertificate;
use Illuminate\Http\Response;

class DeathCertificateController extends Controller
{
    public function update(UpdateDeathCertificateRequest $request, DeathCertificate $death_certificate): DeathCertificateResource
    {
        $this->authorize('update', $death_certificate->family);

        $death_certificate->update($request->validated());

        return new DeathCertificateResource($death_certificate->refresh());
    }

    public function destroy(DeathCertificate $death_certificate): Response
    {
        $this->authorize('update', $death_certificate->family);

        $death_certificate->delete();

        return response()->noContent();
    }
}
