<?php

use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\Fiscal\FiscalYear;
use RohanAdhikari\NepaliDate\Laravel\Blade\BladeDirectives;
use RohanAdhikari\NepaliDate\Laravel\Database\FiscalQueries;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;

// Laravel is not a dev dependency, so these test the helpers behind the
// Blade directives and query macros, which do not need it.

describe('BS column fiscal bounds', function () {
    afterEach(fn () => NepaliDate::defaultLocale('en'));

    it('runs from 1 Shrawan to 1 Shrawan of the next year', function () {
        expect(FiscalQueries::boundsBs(FiscalYear::of(2082)))->toBe(['2082-04-01', '2083-04-01']);
    });

    it('bounds quarters and chaumasiks, crossing into the next BS year', function () {
        $fy = FiscalYear::of(2082);

        expect(FiscalQueries::boundsBs($fy->quarter(1)))->toBe(['2082-04-01', '2082-07-01'])
            ->and(FiscalQueries::boundsBs($fy->quarter(3)))->toBe(['2082-10-01', '2083-01-01'])
            ->and(FiscalQueries::boundsBs($fy->quarter(4)))->toBe(['2083-01-01', '2083-04-01'])
            ->and(FiscalQueries::boundsBs($fy->chaumasik(3)))->toBe(['2082-12-01', '2083-04-01']);
    });

    it('covers the first and last supported fiscal years', function () {
        expect(FiscalQueries::boundsBs(FiscalYear::of(FiscalYear::MIN_YEAR)))->toBe(['1900-04-01', '1901-04-01'])
            ->and(FiscalQueries::boundsBs(FiscalYear::of(FiscalYear::MAX_YEAR)))->toBe(['2099-04-01', '2100-04-01']);
    });

    it('keeps English digits whatever the default locale', function () {
        NepaliDate::defaultLocale('np');

        expect(FiscalQueries::boundsBs(FiscalYear::of(2082)))->toBe(['2082-04-01', '2083-04-01']);
    });

    it('includes a 32nd day and datetime strings, compared as text', function () {
        [$from, $until] = FiscalQueries::boundsBs(FiscalYear::of(2082));
        $inside = fn (string $value) => strcmp($value, $from) >= 0 && strcmp($value, $until) < 0;

        expect($inside('2082-03-32'))->toBeFalse()
            ->and($inside('2082-04-01'))->toBeTrue()
            ->and($inside('2083-03-32'))->toBeTrue()
            ->and($inside('2083-03-32T23:59:59+05:45'))->toBeTrue()
            ->and($inside('2083-04-01'))->toBeFalse()
            ->and($inside('2083-04-01T00:00:00+05:45'))->toBeFalse();
    });
});

describe('fiscal Blade helpers', function () {
    afterEach(fn () => NepaliDate::defaultLocale('en'));

    it('prints the fiscal year, quarter and chaumasik', function () {
        $date = NepaliDate::parse('2082-08-15');

        expect(BladeDirectives::fiscalYear($date))->toBe('2082/83')
            ->and(BladeDirectives::fiscalYear($date, 'np'))->toBe('२०८२/८३')
            ->and(BladeDirectives::fiscalQuarter($date))->toBe('2')
            ->and(BladeDirectives::fiscalQuarter($date, 'np'))->toBe('२')
            ->and(BladeDirectives::fiscalChaumasik($date))->toBe('2')
            ->and(BladeDirectives::fiscalQuarter('2083-01-05'))->toBe('4');
    });

    it('uses the date locale when none is given', function () {
        expect(BladeDirectives::fiscalYear(NepaliDate::parse('2082-08-15')->locale('np')))->toBe('२०८२/८३');
    });

    it('accepts AD dates, BS strings and immutable dates', function () {
        $tz = new DateTimeZone('Asia/Kathmandu');

        expect(BladeDirectives::fiscalYear(new DateTime('2025-07-17 10:00', $tz)))->toBe('2082/83')
            ->and(BladeDirectives::fiscalYear(new DateTime('2025-07-16 10:00', $tz)))->toBe('2081/82')
            ->and(BladeDirectives::fiscalYear('2083-02-10'))->toBe('2082/83')
            ->and(BladeDirectives::fiscalYear(NepaliDateImmutable::parse('2082-04-01')))->toBe('2082/83');
    });

    it('defaults to now', function () {
        expect(BladeDirectives::fiscalYear())->toBe(FiscalYear::current()->label('en'))
            ->and(BladeDirectives::inFiscalYear())->toBeTrue();
    });

    it('checks the fiscal year, by label, start year or FiscalYear', function () {
        expect(BladeDirectives::inFiscalYear('2082-04-01', '2082/83'))->toBeTrue()
            ->and(BladeDirectives::inFiscalYear('2083-03-32', 2082))->toBeTrue()
            ->and(BladeDirectives::inFiscalYear('2082-03-32', FiscalYear::of(2082)))->toBeFalse()
            ->and(BladeDirectives::inFiscalYear('2083-04-01', '2082/83'))->toBeFalse();
    });

    it('checks the fiscal quarter within the given year', function () {
        expect(BladeDirectives::inFiscalQuarter('2082-08-15', 2, '2082/83'))->toBeTrue()
            ->and(BladeDirectives::inFiscalQuarter('2082-10-01', 2, '2082/83'))->toBeFalse()
            ->and(BladeDirectives::inFiscalQuarter('2083-08-15', 2, '2082/83'))->toBeFalse()
            ->and(BladeDirectives::inFiscalQuarter('2083-01-01', 4, 2082))->toBeTrue();
    });

    it('rejects a quarter outside 1-4', function () {
        BladeDirectives::inFiscalQuarter('2082-08-15', 5, 2082);
    })->throws(NepaliDateOutOfBoundsException::class);
});
