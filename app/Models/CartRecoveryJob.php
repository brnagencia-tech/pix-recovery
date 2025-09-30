<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builders\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class CartRecoveryJob extends Model
{
    use HasFactory;

    public const STEP_INITIAL = 'initial';
    public const STEP_AFTER_1H = 'after_1h';
    public const STEP_AFTER_2H = 'after_2h';
    public const STEP_AFTER_24H = 'after_24h';
    public const STEP_AFTER_48H = 'after_48h';
    public const STEP_DONE = 'done';
    public const STEP_CANCELLED = 'cancelled';

    public const STATUS_PENDING = 'pending';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'cart_id',
        'client_id',
        'step',
        'status',
        'scheduled_at',
        'sent_at',
        'attempts',
        'last_error',
        'assigned_to_user_id',
        'acknowledged_at',
        'finished_at',
        'metadata',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'finished_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(CartRecoveryNote::class, 'job_id');
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query->whereNotIn('step', [self::STEP_DONE, self::STEP_CANCELLED])
            ->where('status', self::STATUS_PENDING)
            ->where('scheduled_at', '<=', Carbon::now());
    }

    public function scopeForClient(Builder $query, int $clientId): Builder
    {
        return $query->where('client_id', $clientId);
    }
}
