<?php

use RohanAdhikari\NepaliDate\Constants\Calendar;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;

describe('adding many days', function () {
    it('gives the same date in one jump as in many small steps', function (int $days, int $step) {
        $start = new NepaliDateImmutable(2000, 5, 17, 10, 20, 30);
        $stepped = $start;
        for ($i = 0; $i < intdiv($days, $step); $i++) {
            $stepped = $stepped->addDays($step);
        }
        $jumped = $start->addDays($days);

        expect($jumped->format('Y-m-d H:i:s w'))->toBe($stepped->format('Y-m-d H:i:s w'))
            ->and($jumped->getWeekDay())->toBe((new NepaliDateImmutable($jumped->getYear(), $jumped->getMonth(), $jumped->getDay()))->getWeekDay())
            ->and($jumped->subDays($days)->format('Y-m-d H:i:s w'))->toBe($start->format('Y-m-d H:i:s w'));
    })->with([[60, 30], [62, 31], [64, 32], [90, 30], [366, 6], [3650, 50], [30000, 60], [-64, -32], [-366, -6], [-30000, -60]]);

    it('reaches the first and last day of the table', function () {
        $total = array_sum(array_map('array_sum', Calendar::NEPALI_DATES));
        $first = new NepaliDateImmutable(1899, 1, 1);
        $last = $first->addDays($total - 1);

        expect($last->format('Y-m-d'))->toBe('2101-12-'.Calendar::NEPALI_DATES[2101][11])
            ->and($last->subDays($total - 1)->format('Y-m-d'))->toBe('1899-01-01')
            ->and(fn () => $first->addDays($total))->toThrow(NepaliDateOutOfBoundsException::class)
            ->and(fn () => $last->subDays($total))->toThrow(NepaliDateOutOfBoundsException::class);
    });

    it('throws instead of crashing past the table', function (array $date, string $method, int $amount) {
        expect(fn () => (new NepaliDateImmutable(...$date))->$method($amount))->toThrow(NepaliDateOutOfBoundsException::class);
    })->with([
        'a few days after the end' => [[2101, 12, 20], 'addDays', 20],
        'a few days before the start' => [[1899, 1, 5], 'subDays', 20],
        'many days after the end' => [[2082, 1, 1], 'addDays', 100000],
        'many days before the start' => [[2082, 1, 1], 'subDays', 100000],
        'hours after the end' => [[2101, 12, 31], 'addHours', 48],
        'months after the end' => [[2101, 12, 1], 'addMonths', 1],
        'more days than an int can hold' => [[2082, 1, 1], 'addDays', PHP_INT_MAX],
    ]);

    it('leaves a mutable date as it was when it throws', function (int $days) {
        $date = new NepaliDate(2101, 12, 20, 5, 6, 7);

        expect(fn () => $date->addDays($days))->toThrow(NepaliDateOutOfBoundsException::class)
            ->and($date->format('Y-m-d H:i:s'))->toBe('2101-12-20 05:06:07');
    })->with([20, 63, 5000]);

    it('still respects overflow bounds', function (string $bound, int $days) {
        $date = (new NepaliDateImmutable(2082, 12, 1))->overflowLocal()->overflowBound($bound);

        expect(fn () => $date->addDays($days))->toThrow(NepaliDateOutOfBoundsException::class, 'Overflow detected');
    })->with([['day', 100], ['day', -100], ['month', 100], ['month', 1000]]);

    it('changes a mutable date and leaves an immutable one alone', function () {
        $mutable = new NepaliDate(2082, 1, 1);
        $immutable = new NepaliDateImmutable(2082, 1, 1);

        expect($mutable->addDays(1000))->toBe($mutable)
            ->and($immutable->addDays(1000))->not->toBe($immutable)
            ->and($immutable->format('Y-m-d'))->toBe('2082-01-01');
    });

    it('reports a month without calendar data', function () {
        expect(fn () => Calendar::getDaysInBSMonth(2082, 14))->toThrow(NepaliDateOutOfBoundsException::class, 'year 2082, month 14');
    });
});
