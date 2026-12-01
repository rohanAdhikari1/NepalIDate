<?php

use RohanAdhikari\NepaliDate\Constants\Calendar;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;

describe('date and time validation', function () {
    it('accepts valid dates', function (array $parts) {
        expect(NepaliDate::isValidDateTime(...$parts))->toBeTrue();

        NepaliDate::validateDateTime(...$parts);

        foreach ([NepaliDate::class, NepaliDateImmutable::class] as $class) {
            $date = $class::createSafe(...$parts);

            expect($date)->toBeInstanceOf($class)
                ->and($date->format('c'))->toBe((new $class(...$parts))->format('c'));
        }
    })->with([
        'first day of the table' => [[1900, 1, 1]],
        'last moment of the table' => [[2100, 12, Calendar::NEPALI_DATES[2100][11], 23, 59, 59]],
        'a 32-day month' => [[2082, 4, Calendar::NEPALI_DATES[2082][3]]],
        'midnight' => [[2082, 1, 1, 0, 0, 0]],
    ]);

    it('rejects invalid dates and says which part is wrong', function (array $parts, string $message) {
        expect(NepaliDate::isValidDateTime(...$parts))->toBeFalse()
            ->and(fn () => NepaliDate::validateDateTime(...$parts))->toThrow(NepaliDateOutOfBoundsException::class, $message)
            ->and(fn () => NepaliDate::createSafe(...$parts))->toThrow(NepaliDateOutOfBoundsException::class, $message)
            ->and(fn () => NepaliDateImmutable::createSafe(...$parts))->toThrow(NepaliDateOutOfBoundsException::class, $message);
    })->with([
        'year before the table' => [[1899, 12, 1], 'Invalid BS year: 1899'],
        'year after the table' => [[2101, 1, 1], 'Invalid BS year: 2101'],
        'month 0' => [[2082, 0, 1], 'Invalid month: 0'],
        'month 13' => [[2082, 13, 1], 'Invalid month: 13'],
        'negative month' => [[2082, -3, 1], 'Invalid month: -3'],
        'day 0' => [[2082, 1, 0], 'Invalid day: 0'],
        'day past the month' => [[2082, 1, Calendar::NEPALI_DATES[2082][0] + 1], 'Invalid day: 32'],
        'hour 24' => [[2082, 1, 1, 24], 'Invalid hour: 24'],
        'hour -1' => [[2082, 1, 1, -1], 'Invalid hour: -1'],
        'minute 60' => [[2082, 1, 1, 0, 60], 'Invalid minute: 60'],
        'minute -1' => [[2082, 1, 1, 0, -1], 'Invalid minute: -1'],
        'second 60' => [[2082, 1, 1, 0, 0, 60], 'Invalid second: 60'],
        'second -1' => [[2082, 1, 1, 0, 0, -1], 'Invalid second: -1'],
    ]);

    it('accepts exactly the days of the supported years', function () {
        for ($year = Calendar::START_YEAR_BS; $year <= Calendar::END_YEAR_BS; $year++) {
            foreach (Calendar::NEPALI_DATES[$year] as $i => $days) {
                for ($day = 0; $day <= 33; $day++) {
                    if (NepaliDate::isValidDateTime($year, $i + 1, $day) !== ($day >= 1 && $day <= $days)) {
                        throw new Exception("Wrong answer for $year-".($i + 1)."-$day");
                    }
                }
            }
        }
        expect(true)->toBeTrue();
    });

    it('keeps the timezone', function () {
        expect(NepaliDate::createSafe(2082, 1, 1, timezone: 'UTC')->getTimezone()->getName())->toBe('UTC')
            ->and(NepaliDate::createSafe(2082, 1, 1)->getTimezone()->getName())->toBe((new NepaliDate(2082, 1, 1))->getTimezone()->getName());
    });

    it('leaves the constructor and isValid() as they were', function () {
        expect((new NepaliDate(2082, 14, 1))->isValid())->toBeFalse()
            ->and((new NepaliDate(2082, 1, 1, 25))->isValid())->toBeTrue();
    });
});
