<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Organizer = 'organizer';
    case Student = 'student';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Bootstrap badge colour used in tables. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Admin => 'role-admin',
            self::Organizer => 'role-organizer',
            self::Student => 'role-student',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $r) => $r->value, self::cases());
    }
}
