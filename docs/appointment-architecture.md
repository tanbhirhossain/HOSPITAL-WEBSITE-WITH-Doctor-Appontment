# APPOINTMENT module — structure

## What was wrong

`SlotService` did four jobs at once and decided a slot's status in an
if/else chain, so every new status meant editing that method.

`AppointmentService` had five near-identical methods, each hard-coding the
statuses it would accept, so a new state meant editing the service.

`AppointmentController` shaped table rows and built dropdown lists inline,
and queried `Doctor`/`Department` directly.

`SlotController` validated requests inline.

Booking called `generate()` three times to read three fields off the
result.

---

## The shape now

```
Controllers/          HTTP only: validate, delegate, redirect
Services/             orchestration and business rules
Support/              policies, presentation, lookup helpers
Contracts/            the two open extension points
Repositories/         persistence
Interfaces/           abstractions the services depend on
```

### Open for extension

Two places are meant to grow without editing existing classes.

**Slot statuses** — `Contracts/SlotStatusRule`

| Rule | Status | Priority |
| --- | --- | --- |
| `ExpiredRule` | `expired` | 10 |
| `FullRule` | `booked` | 20 |
| `FreeRule` | `free` | `PHP_INT_MAX` (fallback) |

`SlotStatusResolver` asks each in priority order and takes the first
match. To add a status — `blocked`, `holiday`, anything — write one class
and add it to `SLOT_STATUS_RULES` in the service provider. `FreeRule`
stays last, so a new rule inserted above it narrows `free` automatically.

Expired is checked before full on purpose: a slot that has passed is
expired regardless of whether it filled up.

**Appointment states** — `Contracts/AppointmentTransition`

Each transition declares `from()`, `to()` and the columns it writes.
`TransitionRegistry` holds them by name. A sixth state is a new class plus
an entry in `TRANSITIONS` — `AppointmentService` does not change.

### Dependency inversion

- `Clock` wraps `now()` and is a singleton per request, so every rule and
  transition agrees what "now" is while a set of slots is generated.
- `IntervalPolicy` owns slot length (`ALLOWED`, `DEFAULT`).
- `BookingLookupInterface` is declared in this module and bound to
  `BookingLookupRepository` in the provider, so the booking code no longer
  queries Eloquent or another module's service directly.
- `AppointmentPresenter` shapes table rows; `AppointmentFormOptions`
  builds dropdown lists. The controller passes both straight through.

### Validation

`Requests/Slot/IndexSlotRequest` and `AvailabilityRequest` hold the rules
and expose typed accessors (`doctorId()`, `period()`), so controllers read
no raw input.

---

## Booking availability

The calendar used to enable any date not in the past. A visitor could
pick a Tuesday for a doctor who only works Mondays and only then be told
there were no slots.

`AvailabilityService` decides it from the doctor's published schedule —
the same source the slots come from, so the two cannot disagree.

| Endpoint | Purpose |
| --- | --- |
| `GET /appointments/slots` | slots for one date |
| `GET /appointments/availability` | per-date availability for a month |

A date is unavailable when the doctor publishes no schedule for that
weekday, the date has passed, or every slot on it is taken or expired.
`DoctorScheduleRepository::weekdays()` lets the month view skip
non-working days without generating slots for all of them.

Dates that are unavailable are disabled and struck through; past dates are
dimmed. Slots are disabled when `booked` or `expired`, and carry
per-status tooltips and a legend.

If the availability request fails, nothing is known, so nothing is
selectable — a network error must not silently re-open every date.

---

## Note

Slots are still derived, not stored: a slot is the doctor's schedule for
that weekday split at an interval, classified against existing bookings.
Changing a schedule row changes every future date immediately.

The `appointments` migration has still never run. None of this is
runtime-verified.
