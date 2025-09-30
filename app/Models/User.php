<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'client_id',
        'name',
        'email',
        'password_hash',
        'role',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'role' => UserRole::class,
        ];
    }

    public function setPasswordHashAttribute(string $value): void
    {
        $this->attributes['password_hash'] = str_starts_with($value, '$2y$')
            ? $value
            : Hash::make($value);
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
