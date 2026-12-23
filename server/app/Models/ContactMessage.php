<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;

class ContactMessage extends Model
{
    use LogsChanges;

    protected $fillable = [
        'name',
        'email',
        'message',
        'is_read',
        'reply',
        'replied_at',
        'replied_by',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'replied_at' => 'datetime',
    ];

    public function scopeUnanswered(Builder $query): void
    {
        $query->whereNull('replied_at');
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    // Messages hold visitors' personal data — keep it out of the activity log
    // and record only that a message was read / answered / deleted.
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['is_read', 'replied_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
