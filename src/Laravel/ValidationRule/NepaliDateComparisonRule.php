<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Laravel\ValidationRule;

use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateInterface;

/**
 * Compares Bikram Sambat dates directly.
 *
 * Laravel's before/after rules use strtotime(), which reads a BS string as an
 * AD date and fails on BS days that AD months don't have, such as the 32nd.
 * Values that are not valid Nepali dates are left to NepaliDateRule.
 */
final class NepaliDateComparisonRule implements ValidationRule
{
    public const BEFORE = 'before';

    public const BEFORE_OR_EQUAL = 'before_or_equal';

    public const AFTER = 'after';

    public const AFTER_OR_EQUAL = 'after_or_equal';

    private function __construct(
        private readonly string $operator,
        private readonly NepaliDateInterface|DateTimeInterface|string $date,
    ) {}

    public static function before(NepaliDateInterface|DateTimeInterface|string $date): self
    {
        return new self(self::BEFORE, $date);
    }

    public static function beforeOrEqual(NepaliDateInterface|DateTimeInterface|string $date): self
    {
        return new self(self::BEFORE_OR_EQUAL, $date);
    }

    public static function after(NepaliDateInterface|DateTimeInterface|string $date): self
    {
        return new self(self::AFTER, $date);
    }

    public static function afterOrEqual(NepaliDateInterface|DateTimeInterface|string $date): self
    {
        return new self(self::AFTER_OR_EQUAL, $date);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! $value instanceof NepaliDateInterface && ! $value instanceof DateTimeInterface && ! is_string($value)) {
            return;
        }

        $date = NepaliDate::tryMake($this->date);
        $value = NepaliDate::tryMake($value);

        if ($date === null || $value === null) {
            return;
        }

        try {
            $passes = match ($this->operator) {
                self::BEFORE => $value->lessThan($date),
                self::BEFORE_OR_EQUAL => $value->lessThanOrEqualTo($date),
                self::AFTER => $value->greaterThan($date),
                self::AFTER_OR_EQUAL => $value->greaterThanOrEqualTo($date),
                default => true,
            };
        } catch (\Throwable) {
            return;
        }

        if (! $passes) {
            $fail("validation.{$this->operator}")->translate([
                'date' => $date->format(NepaliDateInterface::FORMAT_DATETIME_24_FULL),
            ]);
        }
    }
}
