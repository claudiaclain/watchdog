<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitorLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'monitor_id',
        'old_value',
        'new_value',
        'status',
        'error_message',
    ];

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    public function isChange(): bool
    {
        return $this->status === 'changed';
    }

    public function isError(): bool
    {
        return $this->status === 'error';
    }
}
