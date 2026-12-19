<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PlatformSetting extends Model
{
    protected $table = 'platform_settings';
    protected $fillable = ['key', 'value'];

    public static function valueFor($key, $default)
    {
        // Keep core pages available while a new installation is being migrated.
        if (! Schema::hasTable('platform_settings')) {
            return $default;
        }

        $setting = static::where('key', $key)->value('value');
        return $setting === null || $setting === '' ? $default : $setting;
    }
}
