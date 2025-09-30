<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'customer_name',
        'customer_phone',
        'items',
        'total',
        'status',
        'provider_charge_id',
        'pix_key',
        'expires_at',
        'paid_at',
        'abandoned_at',
        'cancelled_at',
    ];

    protected $casts = [
        'items' => 'array',
        'total' => 'decimal:2',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'abandoned_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function setCustomerPhoneAttribute(?string $value): void
    {
        $this->attributes['customer_phone'] = $this->normalizePhone($value);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function pixPayments(): HasMany
    {
        return $this->hasMany(PixPayment::class);
    }

    public function recoveryJobs(): HasMany
    {
        return $this->hasMany(CartRecoveryJob::class);
    }

    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsappMessageLog::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if (! $digits) {
            return null;
        }

        $digits = ltrim($digits, '0');

        if (! str_starts_with($digits, '55') && strlen($digits) === 11) {
            $digits = '55' . $digits;
        }

        return '+' . $digits;
    }
}
