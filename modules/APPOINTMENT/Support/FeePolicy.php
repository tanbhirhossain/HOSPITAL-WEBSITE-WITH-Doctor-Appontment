<?php

namespace Modules\APPOINTMENT\Support;

use Modules\APPOINTMENT\Exceptions\FeeException;

/**
 * Visiting vs reporting, and how a payment is taken.
 *
 * Amounts are rounded to two decimals (taka and poisha). Discount cannot
 * exceed the charge; paid is always amount minus discount.
 */
class FeePolicy
{
    public const VISITING = 'visiting';

    public const REPORTING = 'reporting';

    public const TYPES = [self::VISITING, self::REPORTING];

    public const TYPE_LABELS = [
        self::VISITING => 'Visiting fee',
        self::REPORTING => 'Reporting fee',
    ];

    public const CASH = 'cash';

    public const BKASH = 'bkash';

    public const NAGAD = 'nagad';

    public const CARD = 'card';

    public const METHODS = [self::CASH, self::BKASH, self::NAGAD, self::CARD];

    public const METHOD_LABELS = [
        self::CASH => 'Cash',
        self::BKASH => 'bKash',
        self::NAGAD => 'Nagad',
        self::CARD => 'Card',
    ];

    public static function isValidType(string $type): bool
    {
        return in_array($type, self::TYPES, true);
    }

    public static function isValidMethod(string $method): bool
    {
        return in_array($method, self::METHODS, true);
    }

    public static function typeLabel(string $type): string
    {
        return self::TYPE_LABELS[$type] ?? $type;
    }

    public static function methodLabel(string $method): string
    {
        return self::METHOD_LABELS[$method] ?? $method;
    }

    /**
     * New patients pay the visiting fee; returning patients the reporting fee.
     */
    public static function defaultType(?string $patientType): string
    {
        return $patientType === 'returning' ? self::REPORTING : self::VISITING;
    }

    /**
     * @return array{amount: float, discount: float, paid: float}
     */
    public static function settle(float $amount, float $discount = 0.0): array
    {
        $amount = round($amount, 2);
        $discount = round($discount, 2);

        if ($amount <= 0) {
            throw FeeException::amountRequired();
        }

        if ($discount < 0 || $discount > $amount) {
            throw FeeException::invalidDiscount();
        }

        return [
            'amount' => $amount,
            'discount' => $discount,
            'paid' => round($amount - $discount, 2),
        ];
    }
}
