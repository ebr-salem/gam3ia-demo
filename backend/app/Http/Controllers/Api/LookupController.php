<?php

namespace App\Http\Controllers\Api;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Services\NationalIdParser;
use Illuminate\Http\JsonResponse;

class LookupController extends Controller
{
    public function nationalId(string $nationalId): JsonResponse
    {
        $parsed = NationalIdParser::parse($nationalId);

        if ($parsed === null) {
            return response()->json([
                'valid' => false,
                'birth_date' => null,
                'gender' => null,
                'message' => 'الرقم القومي غير صالح.',
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'birth_date' => $parsed['birth_date'],
            'gender' => $parsed['gender'],
            'gender_label' => Gender::from($parsed['gender'])->label(),
        ]);
    }
}
