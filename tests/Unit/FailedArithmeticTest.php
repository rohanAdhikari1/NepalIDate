<?php

use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\NepaliDate;

describe('arithmetic that throws', function () {
    it('leaves a mutable date as it was', function (array $parts, string $method, int $amount) {
        $date = new NepaliDate(...$parts);
        $before = $date->format('Y-m-d H:i:s w');

        expect(fn () => $date->$method($amount))->toThrow(NepaliDateOutOfBoundsException::class)
            ->and($date->format('Y-m-d H:i:s w'))->toBe($before);
    })->with([
        'years after the end' => [[2082, 5, 6, 7, 8, 9], 'addYears', 100],
        'years before the start' => [[2082, 5, 6, 7, 8, 9], 'subYears', 500],
        'quarters after the end' => [[2101, 11, 6, 7, 8, 9], 'addQuarters', 1],
        'months after the end' => [[2101, 12, 6, 7, 8, 9], 'addMonths', 1],
        'months before the start' => [[1899, 1, 6, 7, 8, 9], 'subMonths', 1],
        'months with overflow' => [[2101, 12, 6, 7, 8, 9], 'addMonthsWithOverflow', 1],
        'months without overflow' => [[2101, 12, 6, 7, 8, 9], 'addMonthsNoOverflow', 1],
        'hours after the end' => [[2101, 12, 31, 23, 59, 59], 'addHours', 48],
        'seconds before the start' => [[1899, 1, 1, 0, 0, 0], 'subSeconds', 1],
    ]);

    it('undoes the month when a day bound stops the overflow', function () {
        $date = (new NepaliDate(2082, 7, 30))->overflowLocal()->overflowBound('day')->overflowBound('month', false);

        expect(fn () => $date->addMonthsWithOverflow(1))->toThrow(NepaliDateOutOfBoundsException::class)
            ->and($date->format('Y-m-d'))->toBe('2082-07-30');
    });

    it('leaves a mutable date as it was when a setter throws', function (array $parts, string $method, int $value) {
        $date = new NepaliDate(...$parts);
        $before = $date->format('Y-m-d H:i:s w');

        expect(fn () => $date->$method($value))->toThrow(NepaliDateOutOfBoundsException::class)
            ->and($date->format('Y-m-d H:i:s w'))->toBe($before);
    })->with([
        'month past the end' => [[2101, 12, 6, 7, 8, 9], 'setMonth', 13],
        'month before the start' => [[1899, 1, 6, 7, 8, 9], 'setMonth', 0],
        'day past the end' => [[2101, 12, 6, 7, 8, 9], 'setDay', 40],
        'hour past the end' => [[2101, 12, 30, 7, 8, 9], 'setHour', 48],
        'year outside the table' => [[2082, 5, 6, 7, 8, 9], 'setYear', 2102],
    ]);

    it('can be used again after it throws', function () {
        $date = new NepaliDate(2082, 5, 6);
        try {
            $date->addYears(100);
        } catch (NepaliDateOutOfBoundsException) {
        }

        expect($date->addMonths(1)->format('Y-m-d'))->toBe('2082-06-06');
    });
});
