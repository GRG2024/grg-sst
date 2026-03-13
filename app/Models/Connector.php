<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Connector extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'driver',
        'connector_settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'connector_settings' => 'encrypted:array',
            'is_active' => 'boolean',
        ];
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(EventDispatch::class);
    }
}
