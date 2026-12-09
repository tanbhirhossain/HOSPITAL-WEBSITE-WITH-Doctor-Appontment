<?php

use Modules\APPOINTMENT\Exceptions\FeeException;
use Modules\APPOINTMENT\Support\FeePolicy;

it('settles paid as amount minus discount', function () {
    expect(FeePolicy::settle(1500, 100))->toMatchArray([
        'amount' => 1500.0,
        'discount' => 100.0,
        'paid' => 1400.0,
    ]);
});

it('rounds to two decimals', function () {
    expect(FeePolicy::settle(100.50, 0.10)['paid'])->toBe(100.40);
});

it('rejects a zero amount', function () {
    FeePolicy::settle(0, 0);
})->throws(FeeException::class);

it('rejects a discount larger than the fee', function () {
    FeePolicy::settle(500, 600);
})->throws(FeeException::class);

it('defaults returning patients to the reporting fee', function () {
    expect(FeePolicy::defaultType('returning'))->toBe(FeePolicy::REPORTING)
        ->and(FeePolicy::defaultType('new'))->toBe(FeePolicy::VISITING)
        ->and(FeePolicy::defaultType(null))->toBe(FeePolicy::VISITING);
});
