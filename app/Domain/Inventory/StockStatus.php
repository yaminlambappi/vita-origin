<?php

namespace App\Domain\Inventory;

final class StockStatus
{
    public const QUARANTINE = 'quarantine';

    public const RELEASED = 'released';

    public const RESERVED = 'reserved';

    public const BLOCKED = 'blocked';

    public const DAMAGED = 'damaged';

    public const EXPIRED = 'expired';

    public const IN_TRANSIT = 'in_transit';

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::QUARANTINE,
            self::RELEASED,
            self::RESERVED,
            self::BLOCKED,
            self::DAMAGED,
            self::EXPIRED,
            self::IN_TRANSIT,
        ];
    }

    public static function isAvailableForSale(string $status): bool
    {
        return $status === self::RELEASED;
    }
}
