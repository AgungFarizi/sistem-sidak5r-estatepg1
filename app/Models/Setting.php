<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    public $timestamps = false;

    protected static array $cache = [];

    public static function get(string $key, $default = null)
    {
        if (! array_key_exists($key, self::$cache)) {
            self::$cache[$key] = optional(static::find($key))->value;
        }

        return self::$cache[$key] ?? $default;
    }

    /** Kosongkan cache dalam proses (dipakai pengujian dan proses yang berjalan lama) */
    public static function flushCache(): void
    {
        self::$cache = [];
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        self::$cache[$key] = (string) $value;
    }
}
