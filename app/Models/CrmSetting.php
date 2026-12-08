<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    public static function slaConfig(): array
    {
        $rows = static::whereIn('key', ['yellow_minutes', 'red_minutes', 'sla_hours'])
            ->pluck('value', 'key');

        return [
            'yellow_minutes' => (int) ($rows['yellow_minutes'] ?? 15),
            'red_minutes' => (int) ($rows['red_minutes'] ?? 30),
            'sla_hours' => (int) ($rows['sla_hours'] ?? 24),
        ];
    }
}
