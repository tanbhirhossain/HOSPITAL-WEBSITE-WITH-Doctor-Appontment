# The timeslot system

Availability is derived, never stored. There is no row per slot. A slot is
computed on demand from three inputs, then classified:

```
        doctor_schedules          doctor_rests            appointments
        (when they work)          (when they don't)       (what's taken)
               │                         │                      │
               └────────────┬────────────┘                      │
                            ▼                                   │
                     SlotService::build()  ◄────────────────────┘
                            │
              SlotDurationPolicy  → how long one slot is
              SlotStatusResolver  → free / booked / expired
```

Change a schedule row and every future date reflects it immediately. Mark a
doctor on leave and every date in the range closes.

## The two tables

| | `doctor_schedules` | `doctor_rests` |
|---|---|---|
| Says | when a doctor *normally* works | when they *don't*, despite the rota |
| Grain | one recurring weekday window | a date range |
| Key columns | `day_of_week`, `start_time`, `end_time`, `slot_duration`, `location`, `max_patients`, `availability_status` | `start_date`, `end_date` (nullable), `type`, `reason`, `is_active` |
| Owner | DOCTOR module | DOCTOR module |

A null `end_date` means open-ended — an absence with no return date recorded.

`type` is `leave | emergency | holiday | hajj | umrah | abroad | other`. It is a
`string` column, not an enum, so HR inventing a new kind of absence is a code
change rather than a migration.

## How a date resolves

`SlotService::build(doctorId, day, interval, blocked)`:

1. **Time off wins first.** If the date is in `blocked`, return `[]`. A doctor can
   publish a Monday clinic and still be on leave this Monday.
2. No window published for that weekday → `[]`.
3. Otherwise split each window into `slot_duration`-length consultations
   (or the requested interval), and classify each one.

Windows marked `booked_out` are skipped. Overlapping windows collapse onto one
slot keyed by start time, widest capacity winning.

`AvailabilityService` answers the same question one level up, for a whole month,
and is the source the date picker disables days from.

### Keeping it to one query

`SlotService::getTimeSlotDateWise()` and `AvailabilityService::month()` resolve
the month's absences **once** and pass the map down. Asking per day from inside
`build()` would turn a month view into thirty-odd queries.

## Slot length

`SlotDurationPolicy`, in priority order:

1. an explicit `interval` from the booking form, if it is one we offer
   (`5, 10, 15, 20, 30, 60`);
2. the `slot_duration` published on the shift itself;
3. `IntervalPolicy::DEFAULT` (15 minutes).

Rule 2 is why `IntervalPolicy::resolve()` returns `?int`. It used to collapse
`null` to the default, so by the time `SlotService` saw the value, "no
preference" and "asked for 15" were identical — and a shift published at 30
minutes was silently cut into 15-minute appointments. The controller now passes
the raw value through.

## Statuses

| Status | Meaning |
|---|---|
| `free` | bookable |
| `booked` | booked ≥ capacity |
| `expired` | the slot has passed |

Decided by `SlotStatusResolver` over a priority-ordered rule set
(`ExpiredRule` 10 → `FullRule` 20 → `FreeRule` ∞). Add a status by writing a
`SlotStatusRule` and listing it in `APPOINTMENTServiceProvider::SLOT_STATUS_RULES`.
Occupancy counts `pending | confirmed | completed`.

## Module boundaries

APPOINTMENT must not reach into DOCTOR's repository — that interface is shaped
for DOCTOR's own admin screen and would change for reasons that have nothing to
do with booking. So APPOINTMENT declares a deliberately narrow one:

```php
interface DoctorRestRepositoryInterface {
    public function covering(int $doctorId, Carbon $from, Carbon $to): Collection;
}
```

Same seam as `DoctorScheduleRepositoryInterface`. Both are guarded with
`PageContent::tableReady()` so a booking page renders — empty, not 500 — if a
migration has not run yet.

## Admin

`/admin/doctors/time-off`, permissions `doctor-leave.{view,create,update,delete}`,
nav under Doctor Management. Overlapping live absences for one doctor are
rejected, so the engine can never see two rows for the same date.

`/admin/doctors/schedules` gained **Consultation length** and **Room or location**.

## Relationship to the reference project

Structure follows
[`Hospital-Website-with-Doctor-Appointment-system-with-VILT-Stack`](https://github.com/tanbhirhossain/Hospital-Website-with-Doctor-Appointment-system-with-VILT-Stack)
— its `APPOINTMENT/TimeSlotService` depends on `DoctorTimetableRepositoryInterface`
+ `DoctorRestRepositoryInterface` + `AppointmentRepositoryInterface`, and its
`WEBSITE` module owns the two tables. Same split here: DOCTOR owns the data,
APPOINTMENT owns the engine and declares narrow read interfaces.

Three renames, because the names here were already established:

| Reference | Here |
|---|---|
| `doctor_timetables` | `doctor_schedules` |
| `slot_duration` (dead column) | `slot_duration` (read) |
| `max_patient` | `max_patients` (actually enforced) |

### Defects in the reference, deliberately not copied

1. **`slot_duration` was decorative.** Both slot methods hardcoded
   `$duration = 15`, and the column was missing from `$fillable`, so it could
   neither be written nor read.
2. **Leave did not work.** `TimeSlotService::getTimeSlotDateWise()` did
   `->pluck('date')` against a table with only `start_date`/`end_date`. Every
   value was `null`, `Carbon::parse(null)` returns *now*, and the resulting map
   held a single entry for today — so a fortnight's leave blocked one day, and
   the wrong one. `DoctorRestCalendar` expands ranges properly and is pinned by
   `tests/Unit/Appointment/DoctorRestCalendarTest.php`.
3. **Two repository methods queried a column that does not exist.**
   `findByDrId()` and `findByDrIdAndDate()` filter on `dr_id`; the migration
   creates `doctor_id`.
4. **`BookingController` was wired to nothing.** It calls
   `$this->timeSlotService` and `$this->appointmentService`; neither is
   injected, and both call sites fatal.
5. **Capacity was stored but unused.** `max_patient` was never consulted, so
   only one appointment could ever fit a slot. Kept and enforced here.

## Tests

```
tests/Unit/Appointment/DoctorRestCalendarTest.php   11  range expansion, clamping, merging
tests/Unit/Appointment/SlotServiceTest.php          27  incl. leave and per-shift durations
tests/Unit/Appointment/AvailabilityServiceTest.php  11  incl. month view with leave
tests/Feature/Appointment/DoctorLeaveTest.php       13  end to end: migration → HTTP
tests/Feature/Appointment/SlotAvailabilityTest.php  12  the public endpoints
```

Feature tests derive every date from the clock rather than hard-coding them —
the engine closes past dates, so a test pinned to a literal date would start
failing the day that date went by.
