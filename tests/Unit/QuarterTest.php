<?php

use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;
use RohanAdhikari\NepaliDate\NepaliUnit;

describe('calendar quarters', function () {
    it('localizes the quarter, not the millennium', function () {
        foreach ([1 => '१', 4 => '२', 9 => '३', 12 => '४'] as $month => $expected) {
            $date = new NepaliDate(2082, $month, 1);
            expect($date->getLocaleQuarter())->toBe((string) $date->getQuarter())
                ->and($date->setLocale('np')->getLocaleQuarter())->toBe($expected);
        }
    });

    it('adds and subtracts quarters across years', function () {
        $date = new NepaliDateImmutable(2082, 11, 15);

        expect($date->addQuarters(1)->format('Y-m-d'))->toBe('2083-02-15')
            ->and($date->addQuarter()->format('Y-m-d'))->toBe('2083-02-15')
            ->and($date->subQuarters(4)->format('Y-m-d'))->toBe('2081-11-15')
            ->and($date->modifyUnit(NepaliUnit::Quarter, 2)->format('Y-m-d'))->toBe('2083-05-15')
            ->and($date->format('Y-m-d'))->toBe('2082-11-15');
    });

    it('respects month overflow when adding quarters', function () {
        $date = new NepaliDateImmutable(2081, 2, 32); // 3 months later has 31 days

        expect($date->addQuartersNoOverflow(1)->format('Y-m-d'))->toBe('2081-05-31')
            ->and($date->addQuartersWithOverflow(1)->format('Y-m-d'))->toBe('2081-06-01');
    });

    it('ends the millennium at its last year', function () {
        expect((new NepaliDateImmutable(1950, 5, 1))->endOfMillennium()->format('Y-m-d'))->toBe('2000-12-31')
            ->and((new NepaliDateImmutable(2000, 5, 1))->endOfMillennium()->getYear())->toBe(2000)
            ->and(fn () => (new NepaliDateImmutable(2082, 5, 1))->endOfMillennium())
            ->toThrow(NepaliDateOutOfBoundsException::class);
    });
});
