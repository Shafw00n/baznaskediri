<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPageSetting extends Model
{
    protected $table = 'landing_page_settings';

    protected $fillable = [
        'key',
        'group',
        'label',
        'type',
        'value',
        'sort_order',
    ];

    /**
     * Get a setting value by key, with an optional default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        return $setting ? ($setting->value ?? $default) : $default;
    }

    /**
     * Get all settings as a flat key => value array.
     */
    public static function allAsArray(): array
    {
        return static::orderBy('group')->orderBy('sort_order')
            ->pluck('value', 'key')
            ->toArray();
    }

    /**
     * Get all settings grouped by group name.
     */
    public static function allGrouped(): \Illuminate\Support\Collection
    {
        return static::orderBy('sort_order')
            ->get()
            ->groupBy('group');
    }

    /**
     * Set or update a setting value.
     */
    public static function set(string $key, mixed $value): void
    {
        static::where('key', $key)->update(['value' => $value]);
    }

    /**
     * Batch update multiple settings at once.
     */
    public static function batchUpdate(array $data): void
    {
        foreach ($data as $key => $value) {
            static::where('key', $key)->update(['value' => $value]);
        }
    }
}
