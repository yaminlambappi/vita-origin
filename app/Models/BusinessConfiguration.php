<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessConfiguration extends Model
{
    protected $fillable = [
        'config_group', 'config_key', 'config_value', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'config_value' => 'array',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('config_key', $key)->first();
        if (! $row) {
            return $default;
        }

        return $row->config_value['value'] ?? $row->config_value ?? $default;
    }

    public static function setValue(string $group, string $key, mixed $value, ?int $userId = null): self
    {
        return static::query()->updateOrCreate(
            ['config_key' => $key],
            [
                'config_group' => $group,
                'config_value' => is_array($value) && array_key_exists('value', $value) ? $value : ['value' => $value],
                'updated_by' => $userId,
            ]
        );
    }
}
