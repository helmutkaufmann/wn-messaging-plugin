<?php

namespace Mercator\Messaging\Models;

use Model;

class Log extends Model
{
    public $table = 'mercator_messaging_log';

    protected $fillable = ['channel', 'recipient', 'message', 'success', 'error'];

    protected $casts = ['success' => 'boolean'];

    public static function prune(): void
    {
        $days = (int) Settings::get('log_days', 30) ?: 30;

        static::where('created_at', '<', now()->subDays($days))->delete();
    }
}
