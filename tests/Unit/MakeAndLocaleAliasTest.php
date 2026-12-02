<?php

use RohanAdhikari\NepaliDate\Exceptions\NepaliDateFormatException;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;
use RohanAdhikari\NepaliDate\NepaliNumbers;

describe('NepaliDate::make()', function () {
    it('returns now for null', function () {
        expect(NepaliDate::make()->format('Y-m-d'))->toBe(NepaliDate::now()->format('Y-m-d'));
    });

    it('returns the same instance when it is already the class', function () {
        $date = new NepaliDate(2082, 4, 1);

        expect(NepaliDate::make($date))->toBe($date);
    });

    it('converts another NepaliDateInterface implementation', function () {
        $date = NepaliDate::make(new NepaliDateImmutable(2082, 4, 1, 10, 30));

        expect($date)->toBeInstanceOf(NepaliDate::class)
            ->and($date->format('Y-m-d H:i'))->toBe('2082-04-01 10:30');
    });

    it('converts AD DateTime, DateTimeImmutable and timestamps', function () {
        $mutable = new DateTime('2025-07-17 10:00:00', new DateTimeZone('Asia/Kathmandu'));
        $immutable = DateTimeImmutable::createFromMutable($mutable);

        expect(NepaliDate::make($mutable)->format('Y-m-d H:i'))->toBe('2082-04-01 10:00')
            ->and(NepaliDate::make($immutable)->format('Y-m-d H:i'))->toBe('2082-04-01 10:00')
            ->and(NepaliDate::fromAd($immutable)->format('Y-m-d'))->toBe('2082-04-01')
            ->and(NepaliDate::make($mutable->getTimestamp())->getTimestamp())->toBe($mutable->getTimestamp());
    });

    it('reads strings with a format, falling back to parsing', function () {
        expect(NepaliDate::make('01/04/2082', 'd/m/Y')->format('Y-m-d'))->toBe('2082-04-01')
            ->and(NepaliDate::make('2082-04-01', 'd/m/Y')->format('Y-m-d'))->toBe('2082-04-01')
            ->and(NepaliDate::make('2082-02-32 00:00:00')->format('Y-m-d'))->toBe('2082-02-32');
    });

    it('throws for unreadable strings and tryMake returns null', function () {
        expect(fn () => NepaliDate::make('not a date'))->toThrow(NepaliDateFormatException::class)
            ->and(NepaliDate::tryMake('not a date'))->toBeNull()
            ->and(NepaliDateImmutable::tryMake('2082-04-01'))->toBeInstanceOf(NepaliDateImmutable::class);
    });
});

describe('ne locale alias', function () {
    it('accepts the ISO code ne as Nepali', function () {
        $date = new NepaliDate(2082, 4, 1);

        expect(NepaliDate::localeExists('ne'))->toBeTrue()
            ->and(NepaliDate::normalizeLocale('ne'))->toBe('np')
            ->and($date->setLocale('ne')->getLocale())->toBe('np')
            ->and($date->setLocale('ne')->format('Y'))->toBe((new NepaliDate(2082, 4, 1))->setLocale('np')->format('Y'))
            ->and($date->convertNumberToLocale(12, 'ne'))->toBe('१२');
    });

    it('accepts ne as the global default locale', function () {
        $previous = NepaliDate::getGlobalDefaultLocale();

        try {
            NepaliDate::defaultLocale('ne');

            expect(NepaliDate::getGlobalDefaultLocale())->toBe('np');
        } finally {
            NepaliDate::defaultLocale($previous);
        }
    });
});

describe('ne locale alias in NepaliNumbers', function () {
    it('treats ne like np', function () {
        expect(NepaliNumbers::getNepaliCurrency(1500, true, true, true, 'ne'))
            ->toBe(NepaliNumbers::getNepaliCurrency(1500, true, true, true, 'np'))
            ->and(NepaliNumbers::getNepaliWord(25, true, 'ne'))
            ->toBe(NepaliNumbers::getNepaliWord(25, true, 'np'))
            ->and((NepaliNumbers::converter('ne'))(12))
            ->toBe((NepaliNumbers::converter('np'))(12));
    });
});
