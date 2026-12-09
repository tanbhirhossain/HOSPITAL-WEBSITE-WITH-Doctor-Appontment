<?php

namespace Modules\DOCTOR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorSchedule;

/**
 * Weekly consulting slots, so the profile's schedule list and the four-step
 * booking form have something real to work against.
 *
 * ---------------------------------------------------------------------------
 * This is placeholder data — read before relying on it
 * ---------------------------------------------------------------------------
 * amzhospitalbd.com publishes no rota for its consultants, so there is
 * nothing accurate to transcribe. Every slot below is invented. It exists
 * because the booking flow is unreachable without it: "Choose Date" is
 * derived from the days a doctor actually consults, so with an empty table
 * the form offers no dates and no times at all.
 *
 * Treat it as scaffolding for building and demoing the booking flow, and
 * replace it with real rotas before this goes near a patient.
 *
 * Deterministic on purpose: no fake(), and no randomness. A doctor's id
 * fixes their pattern, so re-seeding produces exactly the same rows and
 * the schedule does not shuffle under you between runs.
 */
class DoctorScheduleSeeder extends Seeder
{
    /**
     * Three shift patterns. Index into this list is chosen from the doctor
     * id, so the assignment is stable across runs.
     *
     * @var array<int, array{days: list<string>, start: string, end: string, type: string}>
     */
    private const ROTAS = [
        ['days' => ['Sat', 'Sun', 'Mon'], 'start' => '10:00:00', 'end' => '13:00:00', 'type' => 'in_person'],
        ['days' => ['Tue', 'Wed', 'Thu'], 'start' => '16:00:00', 'end' => '19:00:00', 'type' => 'both'],
        ['days' => ['Fri', 'Sat'], 'start' => '18:00:00', 'end' => '21:00:00', 'type' => 'online'],
    ];

    /**
     * Which rotas each doctor works, keyed by (doctor id % 3).
     *
     * @var array<int, list<int>>
     */
    private const PATTERNS = [
        0 => [0, 1],
        1 => [0, 2],
        2 => [1],
    ];

    public function run(): void
    {
        Doctor::query()->each(function (Doctor $doctor): void {
            foreach (self::PATTERNS[$doctor->id % 3] as $rotaIndex) {
                $rota = self::ROTAS[$rotaIndex];

                foreach ($rota['days'] as $offset => $day) {
                    DoctorSchedule::query()->updateOrCreate(
                        [
                            'doctor_id' => $doctor->id,
                            'day_of_week' => $day,
                            'start_time' => $rota['start'],
                        ],
                        [
                            'end_time' => $rota['end'],
                            'consultation_type' => $rota['type'],
                            // Deterministic mix: every third slot reads as
                            // limited, the rest available. Never booked_out,
                            // so no doctor is unbookable straight after a seed.
                            'availability_status' => (($doctor->id + $offset) % 3 === 0)
                                ? 'limited'
                                : 'available',
                            'max_patients' => 20,
                            'is_active' => true,
                        ],
                    );
                }
            }
        });
    }
}
