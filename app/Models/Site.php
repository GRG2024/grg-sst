<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Site extends Model
{
    protected $fillable = [
        'name',
        'domain',
        'tracking_domain',
        'token',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Site $site) {
            if (empty($site->token)) {
                $site->token = Str::random(64);
            }
        });
    }

    public function connectors(): HasMany
    {
        return $this->hasMany(Connector::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_site')->withTimestamps();
    }

    public function notifiableUsers(): Collection
    {
        return $this->users()->whereIn('role', ['super_admin', 'reseller'])->get();
    }

    /**
     * Get the base URL for the tracking pixel.
     * Uses the site's custom tracking domain (CNAME) if set, otherwise falls back to APP_URL.
     */
    public function trackingUrl(): string
    {
        if ($this->tracking_domain) {
            return 'https://' . rtrim($this->tracking_domain, '/');
        }

        return rtrim(config('app.url'), '/');
    }
}
