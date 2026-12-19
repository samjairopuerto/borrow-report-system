<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    /** Some lines are handed over or returned while others are still outstanding. */
    case PartiallyFulfilled = 'partially_fulfilled';
    case Completed = 'completed';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    /** Statuses that still hold stock. @return list<string> */
    public static function open(): array
    {
        return [self::Pending->value, self::Approved->value, self::PartiallyFulfilled->value];
    }

    /** Statuses a custodian can hand items over for. @return list<string> */
    public static function collectable(): array
    {
        return [self::Approved->value, self::PartiallyFulfilled->value];
    }
}
