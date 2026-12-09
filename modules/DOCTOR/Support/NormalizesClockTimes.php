<?php

namespace Modules\DOCTOR\Support;

trait NormalizesClockTimes
{
    protected function mergeNormalizedScheduleTimes(): void
    {
        $schedules = $this->input('schedules');
        if (is_array($schedules)) {
            foreach ($schedules as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }
                foreach (['start_time', 'end_time'] as $field) {
                    if (array_key_exists($field, $row)) {
                        $schedules[$index][$field] = ClockTime::toHi($row[$field]);
                    }
                }
            }
            $this->merge(['schedules' => $schedules]);
        }

        foreach (['start_time', 'end_time'] as $field) {
            if ($this->exists($field)) {
                $this->merge([$field => ClockTime::toHi($this->input($field))]);
            }
        }
    }
}
