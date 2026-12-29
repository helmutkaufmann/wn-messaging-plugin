<?php

namespace Mercator\Messaging\Models;

use Model;

class Device extends Model
{
    public $table = 'mercator_messaging_devices';

    protected $fillable = ['name', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'server_key', 'comment'];

    protected $dates = ['last_used_at'];

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
