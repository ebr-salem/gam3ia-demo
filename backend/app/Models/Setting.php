<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use HasFactory;

    private const CACHE_KEY = 'settings.values';

    /**
     * All settings as a key => value map, cached for a short time.
     *
     * @return array<string, string>
     */
    public static function values(): array
    {
        return Cache::remember(self::CACHE_KEY, 60, function (): array {
            return static::query()->pluck('value', 'key')->all();
        });
    }

    public static function getValue(string $key, string $default = '0'): string
    {
        return self::values()[$key] ?? $default;
    }

    public static function setValue(string $key, string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        self::flushCache();
    }

    /**
     * @param  array<string, string>  $values
     */
    public static function setValues(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        self::flushCache();
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
