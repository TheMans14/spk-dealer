<?php

namespace App\Enums;

enum UserRole: string
{
    case AdminPusat = 'admin_pusat';
    case PimpinanPusat = 'pimpinan_pusat';

    public function label(): string
    {
        return match ($this) {
            self::AdminPusat => 'Admin Pusat',
            self::PimpinanPusat => 'Pimpinan Pusat',
        };
    }
}
