<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Monitor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'url',
        'selector',
        'last_value',
        'check_interval',
        'last_checked_at',
        'is_active',
        'notify_email',
    ];

    protected $casts = [
        'last_checked_at' => 'datetime',
        'is_active' => 'boolean',
        'notify_email' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MonitorLog::class);
    }

    public function latestLog(): HasMany
    {
        return $this->hasMany(MonitorLog::class)->latest()->limit(1);
    }

    public function isDueForCheck(): bool
    {
        if (!$this->last_checked_at) {
            return true;
        }

        return match ($this->check_interval) {
            'hourly' => $this->last_checked_at->lt(now()->subHour()),
            'daily'  => $this->last_checked_at->lt(now()->subDay()),
            'weekly' => $this->last_checked_at->lt(now()->subWeek()),
            default  => false,
        };
    }
}
