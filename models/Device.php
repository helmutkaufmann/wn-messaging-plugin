<?php

namespace Mercator\Messaging\Models;

use Model;

class Device extends Model
{
    public $table = 'mercator_messaging_devices';

    protected $fillable = ['name', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'server_key', 'comment', 'waiting_since'];

    protected $dates = ['last_used_at', 'received_at', 'waiting_since'];

    /** Days without confirming a message after which a device counts as inactive. */
    public const INACTIVE_DAYS = 30;

    public function scopeInactive($query)
    {
        return $query->where('waiting_since', '<', now()->subDays(static::INACTIVE_DAYS));
    }

    public function isInactive(): bool
    {
        return $this->waiting_since && $this->waiting_since->lt(now()->subDays(static::INACTIVE_DAYS));
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
