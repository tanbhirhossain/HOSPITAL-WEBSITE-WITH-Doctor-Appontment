<?php

namespace Modules\APPOINTMENT\Services;

use Modules\APPOINTMENT\Models\AppointmentSetting;
use Modules\APPOINTMENT\Support\SerialPolicy;

/**
 * The hospital's default for issuing serials.
 *
 * Confirmation still lets a clerk override the mode per booking; this is
 * only what the dialog opens on.
 */
class AppointmentDesk
{
    public function defaultMode(): string
    {
        $mode = AppointmentSetting::current()->serial_mode;

        return SerialPolicy::isValid((string) $mode) ? (string) $mode : SerialPolicy::AUTO;
    }

    public function serialStart(): int
    {
        $start = (int) AppointmentSetting::current()->serial_start;

        return $start > 0 ? $start : 1;
    }

    public function update(string $mode, int $start): AppointmentSetting
    {
        $setting = AppointmentSetting::current();

        $setting->fill([
            'serial_mode' => SerialPolicy::isValid($mode) ? $mode : SerialPolicy::AUTO,
            'serial_start' => max(1, $start),
        ])->save();

        return $setting->refresh();
    }
}
