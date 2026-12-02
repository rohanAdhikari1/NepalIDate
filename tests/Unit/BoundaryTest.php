<?php

use RohanAdhikari\NepaliDate\Constants\Calendar;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;

describe('boundaries', function () {
    $classes = [NepaliDate::class, NepaliDateImmutable::class];

    it('finds the start and end of each unit', function (string $unit, string $start, string $end) use ($classes) {
        foreach ($classes as $class) {
            $date = fn () => new $class(2082, 5, 31, 13, 24, 35);

            expect($date()->{"startOf$unit"}()->format('Y-m-d H:i:s'))->toBe($start)
                ->and($date()->{"endOf$unit"}()->format('Y-m-d H:i:s'))->toBe($end)
                ->and($date()->startOf($unit)->format('Y-m-d H:i:s'))->toBe($start)
                ->and($date()->endOf($unit)->format('Y-m-d H:i:s'))->toBe($end);
        }
    })->with([
        ['Minute', '2082-05-31 13:24:00', '2082-05-31 13:24:59'],
        ['Hour', '2082-05-31 13:00:00', '2082-05-31 13:59:59'],
        ['Day', '2082-05-31 00:00:00', '2082-05-31 23:59:59'],
        ['Month', '2082-05-01 00:00:00', '2082-05-31 23:59:59'],
        ['Quarter', '2082-04-01 00:00:00', '2082-06-31 23:59:59'],
        ['Year', '2082-01-01 00:00:00', '2082-12-30 23:59:59'],
        ['Decade', '2080-01-01 00:00:00', '2089-12-30 23:59:59'],
    ]);

    it('keeps the weekday right in every month', function () use ($classes) {
        foreach ($classes as $class) {
            foreach ([1900, 2042, 2082, 2100] as $year) {
                for ($month = 1; $month <= 12; $month++) {
                    $last = Calendar::getDaysInBSMonth($year, $month);
                    $date = fn () => new $class($year, $month, 15);

                    expect($date()->startOfMonth()->getWeekDay())->toBe((new $class($year, $month, 1))->getWeekDay())
                        ->and($date()->endOfMonth()->day)->toBe($last)
                        ->and($date()->endOfMonth()->getWeekDay())->toBe((new $class($year, $month, $last))->getWeekDay())
                        ->and($date()->startOfYear()->getWeekDay())->toBe((new $class($year, 1, 1))->getWeekDay());
                }
            }
        }
    });

    it('changes a mutable date and leaves an immutable one alone', function (string $method) {
        $mutable = new NepaliDate(2082, 5, 15, 13, 24, 35);
        $immutable = new NepaliDateImmutable(2082, 5, 15, 13, 24, 35);

        expect($mutable->$method())->toBe($mutable)
            ->and($immutable->$method())->not->toBe($immutable)
            ->and($immutable->format('Y-m-d H:i:s'))->toBe('2082-05-15 13:24:35');
    })->with(['startOfDay', 'endOfDay', 'startOfMonth', 'endOfMonth', 'startOfQuarter', 'endOfQuarter', 'startOfYear', 'endOfYear']);

    it('keeps the timezone', function () {
        expect((new NepaliDateImmutable(2082, 5, 15, 1, 0, 0, 'UTC'))->endOfYear()->format('c'))
            ->toBe((new NepaliDateImmutable(2082, 12, 30, 23, 59, 59, 'UTC'))->format('c'));
    });

    it('uses a startOfDay overridden by a subclass', function () {
        $date = new class(2082, 5, 15) extends NepaliDateImmutable
        {
            public function startOfDay(): static
            {
                return $this->setTime(5, 0, 0);
            }
        };

        expect($date->startOfMonth()->format('Y-m-d H:i:s'))->toBe('2082-05-01 05:00:00')
            ->and($date->startOfYear()->format('Y-m-d H:i:s'))->toBe('2082-01-01 05:00:00');
    });

    it('carries an out-of-range month into the year', function () {
        $date = new NepaliDateImmutable(2082, 14, 1);

        expect($date->startOfQuarter()->format('Y-m-d'))->toBe('2083-01-01')
            ->and($date->endOfQuarter()->format('Y-m-d'))->toBe('2083-03-32');
    });
});
