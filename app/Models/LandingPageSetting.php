<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;

class LandingPageSetting extends Model
{
    use HasAuditLog;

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
        $setting = static::where('key', $key)->first();
        if ($setting && $setting->value !== $value) {
            $setting->update(['value' => $value]);
        }
    }

    /**
     * Batch update multiple settings at once.
     */
    public static function batchUpdate(array $data): void
    {
        if ($data === []) {
            return;
        }

        $settings = static::whereIn('key', array_keys($data))->get()->keyBy('key');

        foreach ($data as $key => $value) {
            $setting = $settings->get($key);
            if ($setting && $setting->value !== $value) {
                $setting->update(['value' => $value]);
            }
        }
    }
}
