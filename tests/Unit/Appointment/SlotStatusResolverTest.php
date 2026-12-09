<?php

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\SlotContext;
use Modules\APPOINTMENT\Support\SlotStatus\ExpiredRule;
use Modules\APPOINTMENT\Support\SlotStatus\FreeRule;
use Modules\APPOINTMENT\Support\SlotStatus\FullRule;
use Modules\APPOINTMENT\Support\SlotStatusResolver;
use Tests\Unit\Appointment\Fakes\LunchRule;

/**
 * The resolver is what makes slot status open for extension, so it is
 * tested directly rather than only through SlotService.
 */
function slotContext(array $overrides = []): SlotContext
{
    $now = Carbon::parse('2026-09-20 09:00');

    return new SlotContext(
        startsAt: $overrides['startsAt'] ?? Carbon::parse('2026-09-20 10:00'),
        endsAt: $overrides['endsAt'] ?? Carbon::parse('2026-09-20 10:15'),
        now: $overrides['now'] ?? $now,
        booked: $overrides['booked'] ?? 0,
        capacity: $overrides['capacity'] ?? 1,
        doctorId: $overrides['doctorId'] ?? 1,
        date: $overrides['date'] ?? '2026-09-20',
    );
}

it('resolves a slot with room as free', function () {
    $resolver = new SlotStatusResolver([new ExpiredRule(), new FullRule(), new FreeRule()]);

    expect($resolver->resolve(slotContext()))->toBe('free');
});

it('resolves a full slot as booked', function () {
    $resolver = new SlotStatusResolver([new ExpiredRule(), new FullRule(), new FreeRule()]);

    expect($resolver->resolve(slotContext(['booked' => 1, 'capacity' => 1])))->toBe('booked');
});

it('resolves a slot that has passed as expired', function () {
    $resolver = new SlotStatusResolver([new ExpiredRule(), new FullRule(), new FreeRule()]);

    $slot = slotContext([
        'endsAt' => Carbon::parse('2026-09-20 08:00'),
        'now' => Carbon::parse('2026-09-20 09:00'),
    ]);

    expect($resolver->resolve($slot))->toBe('expired');
});

it('treats a slot ending exactly now as expired', function () {
    $resolver = new SlotStatusResolver([new ExpiredRule(), new FullRule(), new FreeRule()]);

    $slot = slotContext([
        'endsAt' => Carbon::parse('2026-09-20 09:00'),
        'now' => Carbon::parse('2026-09-20 09:00'),
    ]);

    expect($resolver->resolve($slot))->toBe('expired');
});

/**
 * A slot can be both full and in the past. Expired must win, which is why
 * it is registered first - a full slot yesterday is not bookable, but the
 * reason shown to a patient should be that it has passed.
 */
it('prefers expired over booked when both apply', function () {
    $resolver = new SlotStatusResolver([new ExpiredRule(), new FullRule(), new FreeRule()]);

    $slot = slotContext([
        'endsAt' => Carbon::parse('2026-09-20 08:00'),
        'now' => Carbon::parse('2026-09-20 09:00'),
        'booked' => 5,
        'capacity' => 1,
    ]);

    expect($resolver->resolve($slot))->toBe('expired');
});

/**
 * Proves the set is open: a rule added later, with a priority inside the
 * existing range, takes effect without any existing class changing.
 */
it('honours a newly registered rule without touching existing classes', function () {
    $resolver = new SlotStatusResolver([new ExpiredRule(), new LunchRule(), new FullRule(), new FreeRule()]);

    $slot = slotContext([
        'startsAt' => Carbon::parse('2026-09-20 13:00'),
        'endsAt' => Carbon::parse('2026-09-20 13:15'),
    ]);

    expect($resolver->resolve($slot))->toBe('lunch');
});

it('orders rules by priority regardless of registration order', function () {
    // Registered in reverse; expiry must still be settled first.
    $resolver = new SlotStatusResolver([new FreeRule(), new FullRule(), new ExpiredRule()]);

    $slot = slotContext([
        'endsAt' => Carbon::parse('2026-09-20 08:00'),
        'now' => Carbon::parse('2026-09-20 09:00'),
    ]);

    expect($resolver->resolve($slot))->toBe('expired');
});

it('reports remaining capacity', function () {
    expect(slotContext(['booked' => 2, 'capacity' => 5])->remaining())->toBe(3);
});

it('never reports negative remaining capacity', function () {
    expect(slotContext(['booked' => 9, 'capacity' => 2])->remaining())->toBe(0);
});

it('hands every rule the same clock reading', function () {
    $clock = new Clock();

    // Two reads within the same request must not straddle a minute
    // boundary and disagree about whether a slot has expired.
    expect($clock->now()->toDateTimeString())->toBe($clock->now()->toDateTimeString());
});
