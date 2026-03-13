<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'uuid',
        'event_name',
        'client_id',
        'source',
        'payload',
        'ip_hash',
        'ua_hash',
        'received_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(EventDispatch::class);
    }
}
