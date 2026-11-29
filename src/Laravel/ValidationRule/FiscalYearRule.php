<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Laravel\ValidationRule;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateFormatException;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\Fiscal\FiscalYear;

class FiscalYearRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            if (is_string($value)) {
                FiscalYear::parse($value);

                return;
            }
        } catch (NepaliDateFormatException|NepaliDateOutOfBoundsException) {
            // reported below
        }

        $fail('The :attribute must be a valid Nepali fiscal year, such as 2083/84.');
    }
}
