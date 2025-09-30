<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappMessageLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'client_id',
        'cart_id',
        'to_phone',
        'message_type',
        'payload',
        'meta_response',
        'status',
    ];

    protected $casts = [
        'payload' => 'array',
        'meta_response' => 'array',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(CartRecoveryJob::class, 'job_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }
}
