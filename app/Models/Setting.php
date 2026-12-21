<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'allow_registration' => '1',
        'allow_guests' => '1',
        'default_palette' => 'indigo',
    ];

    public static function get(string $key): ?string
    {
        $value = Cache::rememberForever(
            "settings.{$key}",
            fn () => static::query()->where('key', $key)->value('value') ?? '',
        );

        return $value === '' ? (self::DEFAULTS[$key] ?? null) : $value;
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        Cache::forget("settings.{$key}");
    }

    public static function enabled(string $key): bool
    {
        return static::get($key) === '1';
    }
}
