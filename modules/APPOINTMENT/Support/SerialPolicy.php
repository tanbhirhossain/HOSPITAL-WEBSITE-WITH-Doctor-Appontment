<?php

namespace Modules\APPOINTMENT\Support;

/**
 * How a serial may be issued.
 *
 * Auto takes the next free number for that doctor on that date. Manual
 * lets the clerk type one. The hospital picks a default; each confirmation
 * can override it.
 */
class SerialPolicy
{
    public const AUTO = 'auto';

    public const MANUAL = 'manual';

    public const MODES = [self::AUTO, self::MANUAL];

    public static function isValid(string $mode): bool
    {
        return in_array($mode, self::MODES, true);
    }
}
