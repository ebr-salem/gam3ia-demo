<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Seed the default disbursement settings.
     */
    public function run(): void
    {
        $defaults = [
            'child_sponsorship_amount' => '0',
            'family_aid_amount_a' => '0',
            'family_aid_amount_b' => '0',
            'family_aid_amount_c' => '0',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        Setting::flushCache();
    }
}
