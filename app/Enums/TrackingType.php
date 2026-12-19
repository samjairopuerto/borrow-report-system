<?php

namespace App\Enums;

enum TrackingType: string
{
    /** One physical unit with its own asset tag. */
    case Serialized = 'serialized';
    /** A counted pool that comes back (cables, adapters). */
    case Quantity = 'quantity';
    /** A counted pool that is issued and never returned (batteries, blank media). */
    case Consumable = 'consumable';

    public function label(): string
    {
        return match ($this) {
            self::Serialized => 'Serialized asset',
            self::Quantity => 'Returnable stock',
            self::Consumable => 'Consumable',
        };
    }
}
