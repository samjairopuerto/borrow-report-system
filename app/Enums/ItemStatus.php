<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case CheckedOut = 'checked_out';
    case Maintenance = 'maintenance';
    case Lost = 'lost';
    case Retired = 'retired';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    /** Items in these states can never be requested or handed out. */
    public function isUnloanable(): bool
    {
        return in_array($this, [self::Maintenance, self::Lost, self::Retired], true);
    }

    /** Statuses staff may set by hand. Reserved and checked out are derived from loans. */
    public static function manual(): array
    {
        return [self::Available, self::Maintenance, self::Lost, self::Retired];
    }
}
