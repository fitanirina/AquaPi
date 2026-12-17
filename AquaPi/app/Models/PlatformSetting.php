<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $table = 'platform_settings';
    protected $fillable = ['key', 'value'];

    public static function valueFor($key, $default)
    {
        $setting = static::where('key', $key)->value('value');
        return $setting === null || $setting === '' ? $default : $setting;
    }
}
