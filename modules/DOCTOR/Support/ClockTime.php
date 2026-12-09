<?php

namespace Modules\DOCTOR\Support;

use DateTimeInterface;

/**
 * HTML time inputs and Laravel's `date_format:H:i` rule expect `HH:MM`.
 * SQLite/MySQL TIME columns and Carbon serialize as `HH:MM:SS`; some
 * browsers display (and a few post) `06:00 PM`.
 */
final class ClockTime
{
    public static function toHi(mixed $value): mixed
    {
        if ($value === null) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i');
        }

        if (! is_string($value) && ! is_numeric($value)) {
            return $value;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return $value;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $value, $match) === 1) {
            $hour = (int) $match[1];
            $minute = (int) $match[2];
            if ($hour <= 23 && $minute <= 59) {
                return sprintf('%02d:%02d', $hour, $minute);
            }
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?\s*(AM|PM)$/i', $value, $match) === 1) {
            $hour = (int) $match[1];
            $minute = (int) $match[2];
            $meridiem = strtoupper($match[3]);
            if ($hour >= 1 && $hour <= 12 && $minute <= 59) {
                if ($meridiem === 'PM' && $hour < 12) {
                    $hour += 12;
                }
                if ($meridiem === 'AM' && $hour === 12) {
                    $hour = 0;
                }

                return sprintf('%02d:%02d', $hour, $minute);
            }
        }

        $timestamp = strtotime($value);

        return $timestamp !== false ? date('H:i', $timestamp) : $value;
    }
}
