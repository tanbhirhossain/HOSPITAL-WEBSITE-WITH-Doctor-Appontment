<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\APPOINTMENT\Interfaces\DoctorRestRepositoryInterface;
use Modules\APPOINTMENT\Support\DoctorRestCalendar;

/**
 * The reference project expanded absence ranges with
 * `->pluck('date')` on a table that has no `date` column. Every value was
 * null, Carbon::parse(null) returns *now*, and a fortnight of leave ended
 * up blocking today and nothing else. These tests pin the correct
 * behaviour: a range blocks every date inside it.
 */

/** @return Collection<int, object> */
function rests(object ...$rows): Collection
{
    return new Collection(array_values($rows));
}

function rest(string $start, ?string $end = null): object
{
    return (object) ['start_date' => $start, 'end_date' => $end];
}

function calendar(array $absences): DoctorRestCalendar
{
    $repository = Mockery::mock(DoctorRestRepositoryInterface::class);
    $repository->shouldReceive('covering')->andReturn(rests(...$absences));

    return new DoctorRestCalendar($repository);
}

function between(string $from, string $to): array
{
    return [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->startOfDay()];
}

afterEach(function () {
    Mockery::close();
});

it('blocks every day of a leave range, not just the first', function () {
    [$from, $to] = between('2026-09-20', '2026-09-30');

    $blocked = calendar([rest('2026-09-21', '2026-09-25')])->blockedDays(1, $from, $to);

    expect($blocked)->toHaveKeys(['2026-09-21', '2026-09-22', '2026-09-23', '2026-09-24', '2026-09-25']);
    expect($blocked)->toHaveCount(5);
    expect($blocked)->not->toHaveKey('2026-09-20');
    expect($blocked)->not->toHaveKey('2026-09-26');
});

it('clamps an absence that starts before the window', function () {
    [$from, $to] = between('2026-09-20', '2026-09-24');

    $blocked = calendar([rest('2026-09-10', '2026-09-22')])->blockedDays(1, $from, $to);

    expect(array_keys($blocked))->toBe(['2026-09-20', '2026-09-21', '2026-09-22']);
});

it('clamps an absence that runs past the window', function () {
    [$from, $to] = between('2026-09-20', '2026-09-22');

    $blocked = calendar([rest('2026-09-21', '2026-10-20')])->blockedDays(1, $from, $to);

    expect(array_keys($blocked))->toBe(['2026-09-21', '2026-09-22']);
});

it('treats a missing end date as open ended', function () {
    [$from, $to] = between('2026-09-20', '2026-09-23');

    $blocked = calendar([rest('2026-09-22', null)])->blockedDays(1, $from, $to);

    expect(array_keys($blocked))->toBe(['2026-09-22', '2026-09-23']);
});

it('blocks a single day when start and end are the same', function () {
    [$from, $to] = between('2026-09-20', '2026-09-30');

    expect(calendar([rest('2026-09-23', '2026-09-23')])->blockedDays(1, $from, $to))
        ->toBe(['2026-09-23' => true]);
});

it('ignores an absence entirely outside the window', function () {
    [$from, $to] = between('2026-09-20', '2026-09-24');

    expect(calendar([rest('2026-10-01', '2026-10-05')])->blockedDays(1, $from, $to))->toBe([]);
});

it('merges overlapping absences into one set of dates', function () {
    [$from, $to] = between('2026-09-20', '2026-09-30');

    $blocked = calendar([
        rest('2026-09-21', '2026-09-23'),
        rest('2026-09-22', '2026-09-25'),
    ])->blockedDays(1, $from, $to);

    expect($blocked)->toHaveCount(5);
    expect(array_keys($blocked))->toBe([
        '2026-09-21', '2026-09-22', '2026-09-23', '2026-09-24', '2026-09-25',
    ]);
});

it('answers a single-date question', function () {
    $calendar = calendar([rest('2026-09-21', '2026-09-25')]);

    expect($calendar->isBlocked(1, '2026-09-23'))->toBeTrue();
    expect($calendar->isBlocked(1, '2026-09-20'))->toBeFalse();
    expect($calendar->isBlocked(1, Carbon::parse('2026-09-25')->startOfDay()))->toBeTrue();
});

it('blocks nothing when the doctor has no absences', function () {
    [$from, $to] = between('2026-09-20', '2026-09-30');

    expect(calendar([])->blockedDays(1, $from, $to))->toBe([]);
    expect(calendar([])->isBlocked(1, '2026-09-23'))->toBeFalse();
});

it('returns nothing for an inverted window', function () {
    [$from, $to] = between('2026-09-30', '2026-09-20');

    expect(calendar([rest('2026-09-21', '2026-09-25')])->blockedDays(1, $from, $to))->toBe([]);
});

it('covers a whole month', function () {
    $blocked = calendar([rest('2026-09-05', '2026-09-07')])->blockedDaysForMonth(1, 2026, 9);

    expect(array_keys($blocked))->toBe(['2026-09-05', '2026-09-06', '2026-09-07']);
});
