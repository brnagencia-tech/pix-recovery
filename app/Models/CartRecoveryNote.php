<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartRecoveryNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'user_id',
        'note',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(CartRecoveryJob::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
