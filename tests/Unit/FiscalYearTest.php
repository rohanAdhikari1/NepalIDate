<?php

use RohanAdhikari\NepaliDate\Constants\Calendar;
use RohanAdhikari\NepaliDate\Exceptions\InvalidNepaliDateLocale;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateFormatException;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\Fiscal\FiscalYear;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;

describe('fiscal year', function () {
    afterEach(function () {
        NepaliDate::defaultLocale('en');
        NepaliDate::setDefaultTimeZoneName('Asia/Kathmandu');
        NepaliDate::resetOverflowSettings();
    });

    $ymd = fn ($period) => [$period->start()->format('Y-m-d'), $period->end()->format('Y-m-d')];

    it('runs from 1 Shrawan to the end of Ashadh', function () use ($ymd) {
        $fy = FiscalYear::of(2082);

        expect($ymd($fy))->toBe(['2082-04-01', '2083-03-'.Calendar::getDaysInBSMonth(2083, 3)])
            ->and($fy->startAd()->format('Y-m-d H:i:s P'))->toBe('2025-07-17 00:00:00 +05:45')
            ->and($fy->endAd()->format('H:i:s'))->toBe('23:59:59')
            ->and([$fy->startYear(), $fy->endYear()])->toBe([2082, 2083]);
    });

    it('splits into quarters, chaumasiks and months', function () use ($ymd) {
        $fy = FiscalYear::of(2082);
        $last = fn ($y, $m) => sprintf('%d-%02d-%d', $y, $m, Calendar::getDaysInBSMonth($y, $m));

        expect(array_map($ymd, $fy->quarters()))->toBe([
            ['2082-04-01', $last(2082, 6)], ['2082-07-01', $last(2082, 9)],
            ['2082-10-01', $last(2082, 12)], ['2083-01-01', $last(2083, 3)],
        ])->and(array_map($ymd, $fy->chaumasiks()))->toBe([
            ['2082-04-01', $last(2082, 7)], ['2082-08-01', $last(2082, 11)], ['2082-12-01', $last(2083, 3)],
        ])->and($fy->months())->toHaveCount(12)
            ->and($ymd($fy->month(10)))->toBe(['2083-01-01', $last(2083, 1)])
            ->and(array_map(fn ($m) => $m->number(), $fy->quarter(4)->months()))->toBe([10, 11, 12])
            ->and(fn () => $fy->quarter(0))->toThrow(NepaliDateOutOfBoundsException::class)
            ->and(fn () => $fy->quarter(5))->toThrow(NepaliDateOutOfBoundsException::class)
            ->and(fn () => $fy->chaumasik(4))->toThrow(NepaliDateOutOfBoundsException::class);
    });

    it('covers every day of every supported year exactly once', function () {
        $next = Calendar::bsDayNumber(FiscalYear::MIN_YEAR, 4, 1);
        $errors = [];
        for ($year = FiscalYear::MIN_YEAR; $year <= FiscalYear::MAX_YEAR; $year++) {
            $fy = FiscalYear::of($year);
            foreach (['months', 'quarters', 'chaumasiks'] as $split) {
                $cursor = $next;
                foreach ($fy->$split() as $period) {
                    $start = $period->start();
                    if (Calendar::bsDayNumber($start->getYear(), $start->getMonth(), $start->getDay()) !== $cursor) {
                        $errors[] = "$year $split";
                    }
                    $cursor += $period->days();
                }
                if ($cursor !== $next + $fy->days()) {
                    $errors[] = "$year $split total";
                }
            }
            $adDays = $fy->startAd()->diff($fy->endAd())->days + 1;
            if ($adDays !== $fy->days()) {
                $errors[] = "$year AD days $adDays";
            }
            $next += $fy->days();
        }

        expect($errors)->toBe([]);
    });

    it('gives each day its fiscal year, quarter, chaumasik and boundaries', function () {
        $order = [4, 5, 6, 7, 8, 9, 10, 11, 12, 1, 2, 3];
        $errors = [];
        foreach ([1957, 2000, 2081, 2082, 2099] as $fy) {
            foreach ($order as $i => $month) {
                $year = $month >= 4 ? $fy : $fy + 1;
                for ($day = 1; $day <= Calendar::getDaysInBSMonth($year, $month); $day++) {
                    $d = new NepaliDateImmutable($year, $month, $day, 10, 30, 0);
                    $q = $order[intdiv($i, 3) * 3 + 2];
                    $qy = $q >= 4 ? $fy : $fy + 1;
                    $actual = [$d->getFiscalYear(), $d->getFiscalMonth(), $d->getFiscalQuarter(), $d->getFiscalChaumasik(), $d->endOfFiscalQuarter()->format('Y-m-d H:i:s'), $d->startOfFiscalYear()->format('Y-m-d H:i:s')];
                    $expected = [$fy, $i + 1, intdiv($i, 3) + 1, intdiv($i, 4) + 1, sprintf('%d-%02d-%d 23:59:59', $qy, $q, Calendar::getDaysInBSMonth($qy, $q)), "$fy-04-01 00:00:00"];
                    if ($actual !== $expected) {
                        $errors[] = [$actual, $expected];
                    }
                }
            }
        }

        expect($errors)->toBe([]);
    });

    it('labels years in both locales', function () {
        expect(FiscalYear::of(2083)->label())->toBe('2083/84')
            ->and(FiscalYear::of(2083)->label('np'))->toBe('२०८३/८४')
            ->and(FiscalYear::of(2083)->fullLabel())->toBe('2083/2084')
            ->and(FiscalYear::of(2083)->labelAd())->toBe('2026/27')
            ->and(FiscalYear::of(2099)->label())->toBe('2099/00')
            ->and((new NepaliDate(2083, 8, 13))->setLocale('np')->getLocaleFiscalYear())->toBe('२०८३/८४')
            ->and(fn () => FiscalYear::of(2083)->label('xx'))->toThrow(InvalidNepaliDateLocale::class);

        NepaliDate::defaultLocale('np');
        expect(FiscalYear::of(2083)->label())->toBe('२०८३/८४')
            ->and((string) FiscalYear::of(2083))->toBe('2083/84')
            ->and(json_encode(['fy' => FiscalYear::of(2083)], JSON_UNESCAPED_SLASHES))->toBe('{"fy":"2083/84"}');
    });

    it('parses labels and round-trips every one', function () {
        foreach (['2083/84', '2083/084', '2083/2084', '2083-84', ' 2083/84 ', '२०८३/८४'] as $label) {
            expect(FiscalYear::parse($label)->startYear())->toBe(2083);
        }
        for ($year = FiscalYear::MIN_YEAR; $year <= FiscalYear::MAX_YEAR; $year++) {
            expect(FiscalYear::parse(FiscalYear::of($year)->label())->startYear())->toBe($year);
        }
    });

    it('rejects bad labels', function (string $label) {
        expect(fn () => FiscalYear::parse($label))->toThrow(NepaliDateFormatException::class);
    })->with(['2083/85', '2083/83', '2083', '83/84', '2083/4', '2083/2184', '', 'abc', '2083/84x', "2083/84\nx"]);

    it('rejects years outside the calendar data', function () {
        foreach ([1899, 2100] as $year) {
            expect(fn () => FiscalYear::of($year))->toThrow(NepaliDateOutOfBoundsException::class);
        }
        expect(FiscalYear::of(2099)->endAd()->format('Y'))->toBe('2043')
            ->and(fn () => FiscalYear::of(2099)->next())->toThrow(NepaliDateOutOfBoundsException::class)
            ->and(fn () => (new NepaliDate(1900, 1, 1))->fiscalYear())->toThrow(NepaliDateOutOfBoundsException::class);
    });

    it('knows what it contains, to the second and across timezones', function () {
        $fy = FiscalYear::of(2082);

        expect($fy->contains($fy->start()))->toBeTrue()
            ->and($fy->contains($fy->end()))->toBeTrue()
            ->and($fy->contains($fy->start()->subSeconds(1)))->toBeFalse()
            ->and($fy->contains($fy->next()->start()))->toBeFalse()
            ->and($fy->contains('2082-04-01'))->toBeTrue()
            ->and($fy->contains('2082-03-31'))->toBeFalse()
            // 18:15 UTC is midnight in Kathmandu.
            ->and($fy->contains(new DateTime('2025-07-16 18:14:59 UTC')))->toBeFalse()
            ->and($fy->contains(new DateTimeImmutable('2025-07-16 18:15:00 UTC')))->toBeTrue()
            ->and(FiscalYear::from(new DateTime('2025-07-16 18:15:00 UTC'))->startYear())->toBe(2082)
            ->and(FiscalYear::from(new DateTime('2025-07-16 18:14:59 UTC'))->startYear())->toBe(2081);
    });

    it('does not depend on the default timezone', function () {
        NepaliDate::setDefaultTimeZoneName('UTC');
        $fy = FiscalYear::of(2082);

        expect($fy->startAd()->format('c'))->toBe('2025-07-17T00:00:00+05:45')
            ->and($fy->contains('2082-04-01'))->toBeTrue()
            ->and($fy->contains('2082-04-01T00:00:00+00:00'))->toBeTrue()
            // The last day of Ashadh 2082 is the 32nd; 18:15 UTC that day is already 1 Shrawan in Kathmandu.
            ->and($fy->contains('2082-03-32T18:14:59+00:00'))->toBeFalse()
            ->and($fy->contains('2082-03-32T18:15:00+00:00'))->toBeTrue()
            ->and(NepaliDate::getDefaultTimeZoneName())->toBe('UTC')
            ->and(fn () => $fy->contains('garbage'))->toThrow(NepaliDateFormatException::class)
            ->and(NepaliDate::getDefaultTimeZoneName())->toBe('UTC');
    });

    it('counts elapsed and remaining days', function () {
        $fy = FiscalYear::of(2082);

        expect($fy->elapsedDays('2082-04-01'))->toBe(1)
            ->and($fy->elapsedDays('2082-05-01'))->toBe(Calendar::getDaysInBSMonth(2082, 4) + 1)
            ->and($fy->remainingDays($fy->end()))->toBe(0)
            ->and($fy->elapsedDays('2070-01-01'))->toBe(0)
            ->and($fy->remainingDays('2070-01-01'))->toBe($fy->days())
            ->and($fy->elapsedDays('2090-01-01'))->toBe($fy->days())
            ->and($fy->elapsedDays('2082-05-01') + $fy->remainingDays('2082-05-01'))->toBe($fy->days());
    });

    it('compares and navigates', function () {
        $d = new NepaliDate(2083, 3, 31);

        expect($d->isSameFiscalYear('2082-04-01'))->toBeTrue()
            ->and($d->isSameFiscalYear('2083-04-01'))->toBeFalse()
            ->and($d->isSameFiscalQuarter(new NepaliDateImmutable(2083, 1, 1)))->toBeTrue()
            ->and($d->isSameFiscalQuarter('2082-04-01'))->toBeFalse()
            ->and(FiscalYear::of(2082)->next()->previous()->equals(FiscalYear::of(2082)))->toBeTrue()
            ->and(FiscalYear::current()->contains(NepaliDate::now()))->toBeTrue();
    });

    it('moves mutable dates in place, copies immutable ones, and ignores overflow bounds', function () {
        NepaliDate::overflowGlobal();
        $mutable = (new NepaliDate(2081, 2, 32, 5, 5, 5, 'UTC'))->setLocale('np');
        $result = $mutable->endOfFiscalQuarter();
        $immutable = new NepaliDateImmutable(2081, 2, 32);

        expect($result)->toBe($mutable)
            ->and($mutable->getTimezoneName())->toBe('UTC')
            ->and($mutable->getLocale())->toBe('np')
            ->and($immutable->startOf('fiscalYear')->format('Y-m-d'))->toBe('2080-04-01')
            ->and($immutable->format('Y-m-d'))->toBe('2081-02-32');
    });

    it('keeps the calendar quarter separate', function () {
        $d = new NepaliDate(2083, 8, 13);

        expect($d->getQuarter())->toBe(3)
            ->and($d->getFiscalQuarter())->toBe(2)
            ->and($d->fiscalQuarter)->toBe(2)
            ->and($d->fiscalYear)->toBe(2083);
    });
});
