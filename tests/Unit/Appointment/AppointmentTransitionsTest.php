<?php

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Exceptions\AppointmentException;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\TransitionRegistry;
use Modules\APPOINTMENT\Support\Transitions\CancelTransition;
use Modules\APPOINTMENT\Support\Transitions\CompleteTransition;
use Modules\APPOINTMENT\Support\Transitions\ConfirmTransition;
use Modules\APPOINTMENT\Support\Transitions\RejectTransition;
use Modules\APPOINTMENT\Support\Transitions\ReopenTransition;

function fakeClock(string $at = '2026-09-20 09:00'): Clock
{
    $clock = Mockery::mock(Clock::class);
    $clock->shouldReceive('now')->andReturn(Carbon::parse($at));
    $clock->shouldReceive('today')->andReturn(Carbon::parse($at)->startOfDay());

    return $clock;
}

function pending(string $status = 'pending', array $extra = []): Appointment
{
    return new Appointment(array_merge([
        'id' => 1,
        'status' => $status,
        'notes' => null,
    ], $extra));
}

afterEach(function () {
    Mockery::close();
});

it('confirms from pending only', function () {
    $transition = new ConfirmTransition(fakeClock());

    expect($transition->name())->toBe('confirm')
        ->and($transition->to())->toBe('confirmed')
        ->and($transition->from())->toBe(['pending']);
});

it('stamps the confirmation time from the injected clock', function () {
    $columns = (new ConfirmTransition(fakeClock('2026-09-20 09:00')))->columns(pending());

    expect($columns['status'])->toBe('confirmed')
        ->and($columns['confirmed_at']->toDateTimeString())->toBe('2026-09-20 09:00:00')
        ->and($columns)->not->toHaveKey('serial');
});

it('writes the issued serial when the service supplies one', function () {
    $columns = (new ConfirmTransition(fakeClock()))->columns(pending(), [
        'serial' => 7,
        'serial_mode' => 'manual',
    ]);

    expect($columns['serial'])->toBe(7)
        ->and($columns['serial_mode'])->toBe('manual');
});

it('rejects from pending and confirmed, recording the reason', function () {
    $transition = new RejectTransition(fakeClock());

    expect($transition->from())->toBe(['pending', 'confirmed'])
        ->and($transition->columns(pending(), ['reason' => 'Slot withdrawn']))
        ->toMatchArray(['status' => 'rejected', 'rejection_reason' => 'Slot withdrawn']);
});

it('rejects with a null reason when none is given', function () {
    $columns = (new RejectTransition(fakeClock()))->columns(pending());

    expect($columns['rejection_reason'])->toBeNull()
        ->and($columns['rejected_at'])->not->toBeNull();
});

it('appends a cancellation reason to existing notes', function () {
    $columns = (new CancelTransition(fakeClock()))->columns(
        pending('confirmed', ['notes' => 'Called ahead.']),
        ['reason' => 'Patient unwell'],
    );

    expect($columns['notes'])->toBe('Called ahead. | Cancelled: Patient unwell');
});

it('leaves notes untouched when no reason is given', function () {
    $columns = (new CancelTransition(fakeClock()))->columns(
        pending('confirmed', ['notes' => 'Called ahead.']),
    );

    expect($columns['notes'])->toBe('Called ahead.');
});

it('releases the serial when a booking is cancelled', function () {
    $columns = (new CancelTransition(fakeClock()))->columns(
        pending('confirmed', ['serial' => 4, 'serial_mode' => 'auto']),
    );

    expect($columns['serial'])->toBeNull()
        ->and($columns['serial_mode'])->toBeNull();
});

it('releases the serial when a booking is rejected', function () {
    $columns = (new RejectTransition(fakeClock()))->columns(
        pending('confirmed', ['serial' => 4, 'serial_mode' => 'manual']),
    );

    expect($columns['serial'])->toBeNull()
        ->and($columns['serial_mode'])->toBeNull();
});

it('completes from confirmed only', function () {
    $transition = new CompleteTransition(fakeClock());

    expect($transition->from())->toBe(['confirmed'])
        ->and($transition->columns(pending('confirmed')))->toBe(['status' => 'completed']);
});

it('clears the rejection fields when reopening', function () {
    $columns = (new ReopenTransition(fakeClock()))->columns(
        pending('rejected', ['rejection_reason' => 'Slot withdrawn']),
    );

    expect($columns)->toMatchArray([
        'status' => 'pending',
        'cancelled_at' => null,
        'rejected_at' => null,
        'rejection_reason' => null,
        'serial' => null,
        'serial_mode' => null,
        'confirmed_at' => null,
    ]);
});

it('looks transitions up by name', function () {
    $registry = new TransitionRegistry([
        new ConfirmTransition(fakeClock()),
        new CancelTransition(fakeClock()),
    ]);

    expect($registry->has('confirm'))->toBeTrue()
        ->and($registry->get('confirm')->to())->toBe('confirmed')
        ->and($registry->has('complete'))->toBeFalse();
});

it('throws for a transition that is not registered', function () {
    (new TransitionRegistry())->get('confirm');
})->throws(AppointmentException::class);

it('lists every target status', function () {
    $registry = new TransitionRegistry([
        new ConfirmTransition(fakeClock()),
        new CompleteTransition(fakeClock()),
    ]);

    expect($registry->targets())->toBe(['confirm' => 'confirmed', 'complete' => 'completed']);
});

/**
 * A state machine is only correct if the transitions, taken together,
 * describe the whole lifecycle. This is the single place that asserts it.
 */
it('covers every status the lifecycle uses', function () {
    $registry = new TransitionRegistry([
        new ConfirmTransition(fakeClock()),
        new RejectTransition(fakeClock()),
        new CancelTransition(fakeClock()),
        new CompleteTransition(fakeClock()),
        new ReopenTransition(fakeClock()),
    ]);

    $reachable = collect($registry->targets())->values()
        ->push(Appointment::PENDING)
        ->unique()
        ->values()
        ->all();

    expect($reachable)->toEqualCanonicalizing(Appointment::STATUSES);
});
