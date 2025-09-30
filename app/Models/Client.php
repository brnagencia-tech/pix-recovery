<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'whatsapp_phone',
        'meta_phone_id',
        'meta_access_token',
        'config_json',
        'is_active',
        'paused_at',
    ];

    protected $casts = [
        'config_json' => 'array',
        'is_active' => 'boolean',
        'paused_at' => 'datetime',
    ];

    protected $hidden = [
        'meta_access_token',
    ];

    public function setMetaAccessTokenAttribute(?string $value): void
    {
        $this->attributes['meta_access_token'] = $value ? Crypt::encryptString($value) : null;
    }

    public function setWhatsappPhoneAttribute(?string $value): void
    {
        $this->attributes['whatsapp_phone'] = $this->normalizePhone($value);
    }

    public function getMetaAccessTokenDecryptedAttribute(): ?string
    {
        if (! $this->meta_access_token) {
            return null;
        }

        try {
            return Crypt::decryptString($this->meta_access_token);
        } catch (DecryptException) {
            return null;
        }
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function recoveryJobs(): HasMany
    {
        return $this->hasMany(CartRecoveryJob::class);
    }

    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsappMessageLog::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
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

        if (! str_starts_with($digits, '55') && strlen($digits) >= 10) {
            $digits = '55' . $digits;
        }

        return '+' . $digits;
    }
}
