<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    private const KEYS = [
        'child_sponsorship_amount',
        'family_aid_amount_a',
        'family_aid_amount_b',
        'family_aid_amount_c',
    ];

    public function index(): JsonResponse
    {
        $values = Setting::values();

        $data = [];

        foreach (self::KEYS as $key) {
            $data[$key] = $values[$key] ?? '0';
        }

        return response()->json([
            'data' => $data,
            'configured' => $this->isConfigured($data),
        ]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $this->authorize('update', Setting::class);

        $validated = $request->validated();

        Setting::setValues($validated);

        return response()->json([
            'message' => 'تم حفظ إعدادات الصرف بنجاح.',
            'data' => $validated,
        ]);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function isConfigured(array $data): bool
    {
        foreach ($data as $value) {
            if ((float) $value <= 0) {
                return false;
            }
        }

        return true;
    }
}
