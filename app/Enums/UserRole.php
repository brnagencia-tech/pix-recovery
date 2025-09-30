<?php

namespace App\Enums;

enum UserRole: string
{
    case MASTER = 'master';
    case ADMIN = 'admin';
    case STAFF = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::MASTER => 'Master',
            self::ADMIN => 'Admin',
            self::STAFF => 'Funcionário',
        };
    }
}
