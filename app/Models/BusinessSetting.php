<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    protected $fillable = ['name', 'tagline', 'phone', 'whatsapp', 'address', 'city', 'logo_path', 'queue_enabled'];

    protected $casts = ['queue_enabled' => 'boolean'];

    /** The single settings row for this deployment (one business per install). */
    public static function current(): self
    {
        return static::query()->firstOrCreate([]);
    }

    public static function flushCache(): void
    {
        // No caching: one row, queried fresh so edits show immediately.
    }
}
