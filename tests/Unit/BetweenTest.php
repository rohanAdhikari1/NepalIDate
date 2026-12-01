<?php

use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;

describe('between', function () {
    $start = fn () => new NepaliDateImmutable(2082, 1, 1);
    $end = fn () => new NepaliDateImmutable(2082, 12, 30);

    it('includes the ends by default and excludes them on request', function (NepaliDate $date, bool $included, bool $excluded) use ($start, $end) {
        foreach ([[$start(), $end()], [$end(), $start()]] as [$a, $b]) {
            expect($date->between($a, $b))->toBe($included)
                ->and($date->isBetween($a, $b))->toBe($included)
                ->and($date->betweenIncluded($a, $b))->toBe($included)
                ->and($date->between($a, $b, false))->toBe($excluded)
                ->and($date->betweenExcluded($a, $b))->toBe($excluded);
        }
    })->with([
        'a second before the start' => [fn () => new NepaliDateImmutable(2081, 12, 31, 23, 59, 59), false, false],
        'the start' => [fn () => new NepaliDateImmutable(2082, 1, 1), true, false],
        'a second after the start' => [fn () => new NepaliDateImmutable(2082, 1, 1, 0, 0, 1), true, true],
        'a second before the end' => [fn () => new NepaliDateImmutable(2082, 12, 29, 23, 59, 59), true, true],
        'the end' => [fn () => new NepaliDateImmutable(2082, 12, 30), true, false],
        'a second after the end' => [fn () => new NepaliDateImmutable(2082, 12, 30, 0, 0, 1), false, false],
    ]);

    it('handles a range of one moment', function () use ($start) {
        expect($start()->between($start(), $start()))->toBeTrue()
            ->and($start()->between($start(), $start(), false))->toBeFalse();
    });

    it('accepts strings', function () use ($start) {
        expect($start()->between('2081-01-01', '2083-01-01'))->toBeTrue()
            ->and($start()->between('2083-01-01', '2084-01-01'))->toBeFalse();
    });

    it('compares moments across timezones', function () use ($start) {
        // Midnight in Kathmandu is 18:15 UTC the day before.
        $utc = fn (int $minute) => new NepaliDateImmutable(2081, 12, 31, 18, $minute, 0, 'UTC');

        expect($start()->between($utc(15), $utc(16)))->toBeTrue()
            ->and($start()->between($utc(15), $utc(16), false))->toBeFalse()
            ->and($start()->between($utc(16), $utc(17)))->toBeFalse();
    });

    it('does not change any of the dates', function () {
        [$date, $a, $b] = [new NepaliDate(2082, 5, 5), new NepaliDate(2083, 1, 1), new NepaliDate(2082, 1, 1)];
        $date->between($a, $b);

        expect([$date->format('Y-m-d'), $a->format('Y-m-d'), $b->format('Y-m-d')])
            ->toBe(['2082-05-05', '2083-01-01', '2082-01-01']);
    });
});
