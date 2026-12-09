<?php

namespace Modules\APPOINTMENT\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\APPOINTMENT\Support\SerialPolicy;

/**
 * Singleton desk policy. First read creates the default row so a fresh
 * install does not need a seeder just to confirm a booking.
 */
class AppointmentSetting extends Model
{
    protected $fillable = [
        'serial_mode',
        'serial_start',
    ];

    protected function casts(): array
    {
        return [
            'serial_start' => 'integer',
        ];
    }

    protected $attributes = [
        'serial_mode' => SerialPolicy::AUTO,
        'serial_start' => 1,
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'serial_mode' => SerialPolicy::AUTO,
            'serial_start' => 1,
        ]);
    }
}
