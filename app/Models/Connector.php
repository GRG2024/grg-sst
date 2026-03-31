<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Connector extends Model
{
    protected $fillable = [
        'site_id',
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

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(EventDispatch::class);
    }
}
