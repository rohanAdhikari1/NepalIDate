<?php

use RohanAdhikari\NepaliDate\Exceptions\NepaliDateFormatException;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\NepaliDate;

/**
 * Reference parser: every format in order, regex only, no shape check.
 */
final class ReferenceParser extends NepaliDate
{
    public static function parseAll(string $input): ?NepaliDate
    {
        foreach (array_merge(array_keys(self::$userFormats), self::$defaultFormats) as $format) {
            if ($date = self::parseFromRegex(self::getRegexForFormat((string) $format), $input)) {
                return $date;
            }
        }

        return null;
    }
}

describe('format', function () {
    $date = fn () => new NepaliDate(2082, 7, 15, 14, 5, 9, 'Asia/Kathmandu');

    it('formats every token', function () use ($date) {
        $d = $date();
        expect($d->format('Y-m-d H:i:s'))->toBe('2082-07-15 14:05:09')
            ->and($d->format('l, F j, Y g:i A'))->toBe('Saturday, Kartik 15, 2082 2:05 PM')
            ->and($d->format('D, d M Y'))->toBe('Sat, 15 Kar 2082')
            ->and($d->format('y n j G h a A w'))->toBe('82 7 15 14 02 pm PM 7')
            ->and($d->format('e O P Z'))->toBe('Asia/Kathmandu +0545 +05:45 20700')
            ->and($d->format('c'))->toBe('2082-07-15T14:05:09+05:45')
            ->and($d->format('r'))->toBe('Sat, 15 Kar 2082 14:05:09 +0545')
            ->and($d->format('U'))->toBe('1761985209');
    });

    it('formats in the Nepali locale', function () use ($date) {
        $d = $date()->setLocale('np');
        expect($d->format('Y-m-d H:i:s'))->toBe('२०८२-०७-१५ १४:०५:०९')
            ->and($d->format('l, F j, Y g:i A'))->toBe('शनिबार, कार्तिक १५, २०८२ २:०५ PM');
    });

    it('handles repeated tokens, empty formats and multibyte text', function () use ($date) {
        $d = $date();
        expect($d->format('YY-mm'))->toBe('20822082-0707')
            ->and($d->format(''))->toBe('')
            ->and($d->format('Y年m月d日'))->toBe('2082年07月15日');
    });
});

describe('parse', function () {
    afterEach(fn () => NepaliDate::resetDefaultParserFormats());

    it('parses every default format', function () {
        expect(NepaliDate::parse('2082-07-15')->format('Y-m-d H:i:s'))->toBe('2082-07-15 00:00:00')
            ->and(NepaliDate::parse('2082-7-15')->format('Y-m-d'))->toBe('2082-07-15')
            ->and(NepaliDate::parse('2082-07-15 10:20:30')->format('Y-m-d H:i:s'))->toBe('2082-07-15 10:20:30')
            ->and(NepaliDate::parse('2082-07-15 10:20:30 PM')->format('H:i:s'))->toBe('22:20:30')
            ->and(NepaliDate::parse('10:20 PM')->format('H:i:s'))->toBe('22:20:00')
            ->and(NepaliDate::parse('10:20:30 AM')->format('H:i:s'))->toBe('10:20:30')
            ->and(NepaliDate::parse('10:20')->format('H:i:s'))->toBe('10:20:00')
            ->and(NepaliDate::parse('10:20:30')->format('H:i:s'))->toBe('10:20:30')
            ->and(NepaliDate::parse('1761985209')->format('Y-m-d H:i:s'))->toBe('2082-07-15 14:05:09')
            ->and(NepaliDate::parse('2082-07-15T10:20:30+05:45')->format('c'))->toBe('2082-07-15T10:20:30+05:45')
            ->and(NepaliDate::parse('Sat, 15 Kar 2082 10:20:30 +0545')->format('r'))->toBe('Sat, 15 Kar 2082 10:20:30 +0545')
            ->and(NepaliDate::parse('Sat, 15 Kar 2082 10:20:30')->format('Y-m-d H:i:s'))->toBe('2082-07-15 10:20:30')
            ->and(NepaliDate::parse('Saturday, Kartik 15, 2082 10:20 AM')->format('Y-m-d H:i'))->toBe('2082-07-15 10:20')
            ->and(NepaliDate::parse('२०८२-०७-१५')->format('Y-m-d'))->toBe('2082-07-15');
    });

    it('keeps a parsed UTC offset exactly, without switching to a DST zone', function () {
        // 2082-07-15 BS is 1 Nov 2025, when New York is on -04:00; the input said -05:00.
        $date = NepaliDate::parse('2082-07-15T10:20:30-05:00');

        expect($date->toAd()->format('c'))->toBe('2025-11-01T10:20:30-05:00')
            ->and($date->getTimezone()->getName())->toBe('-05:00')
            ->and(NepaliDate::parse('2082-07-15T10:20:30+00:00')->getTimezone()->getName())->toBe('UTC');
    });

    it('treats format characters other than tokens literally', function () {
        expect(NepaliDate::createFromFormat('Y/m/d', '2082/07/15')->format('Y-m-d'))->toBe('2082-07-15')
            ->and(NepaliDate::createFromFormat('Y.m.d', '2082.07.15')->format('Y-m-d'))->toBe('2082-07-15')
            ->and(fn () => NepaliDate::createFromFormat('Y.m.d', '2082x07x15'))->toThrow(NepaliDateFormatException::class);
    });

    it('tries user formats first, then the defaults', function () {
        NepaliDate::addDefaultParserFormats(['d/m/Y', 'Y-d-m']);

        expect(NepaliDate::parse('15/07/2082')->format('Y-m-d'))->toBe('2082-07-15')
            ->and(NepaliDate::parse('2082-07-05')->format('Y-m-d'))->toBe('2082-05-07');
    });

    it('rejects input that matches no format', function () {
        expect(fn () => NepaliDate::parse('garbage'))->toThrow(NepaliDateFormatException::class)
            ->and(fn () => NepaliDate::parse(''))->toThrow(NepaliDateFormatException::class)
            ->and(fn () => NepaliDate::parse('2082-13-01'))->toThrow(NepaliDateFormatException::class);
    });

    it('gives the same result as trying every format in order', function () {
        NepaliDate::addDefaultParserFormats(['d/m/Y', 'Y.m.d', 'YmdHis']);
        $formats = ['Y-m-d', 'Y-n-d', 'Y-m-d H:i:s', 'Y-m-d h:i:s A', 'h:i A', 'H:i:s', 'c', 'r',
            'D, d M Y H:i:s', 'l, F j, Y g:i A', 'd/m/Y', 'Y.m.d', 'YmdHis', 'j F Y'];
        $describe = function (callable $parse): string {
            try {
                $date = $parse();

                return $date === null ? 'no match' : $date->format('H:i:s e');
            } catch (NepaliDateFormatException) {
                return 'no match';
            } catch (Throwable $e) {
                return get_class($e);
            }
        };

        $mismatches = [];
        mt_srand(7);
        for ($i = 0; $i < 150; $i++) {
            $date = new NepaliDate(mt_rand(1950, 2099), mt_rand(1, 12), mt_rand(1, 29), mt_rand(0, 23), mt_rand(0, 59), mt_rand(0, 59));
            $date->setLocale($i % 2 ? 'en' : 'np');
            foreach ($formats as $format) {
                $text = $date->format($format);
                foreach ([$text, strtolower($text), substr($text, 1), str_replace('-', '/', $text)] as $input) {
                    $expected = $describe(fn () => ReferenceParser::parseAll($input));
                    $actual = $describe(fn () => NepaliDate::parse($input));
                    if ($expected !== $actual) {
                        $mismatches[] = [$input, $expected, $actual];
                    }
                }
            }
        }

        expect($mismatches)->toBe([]);
    });

    it('rejects a NepaliDate whose year is outside the calendar data', function () {
        expect(fn () => new NepaliDate(6052, 1, 1))
            ->toThrow(NepaliDateOutOfBoundsException::class, 'Invalid BS year: 6052. Valid range is 1900 to 2100.');
    });

    it('formats and parses 10,000 dates quickly', function () {
        $date = new NepaliDate(2082, 7, 15, 14, 5, 9);
        $date->format('Y-m-d');
        NepaliDate::parse('2082-07-15');

        $start = hrtime(true);
        for ($i = 0; $i < 10_000; $i++) {
            $date->format('Y-m-d H:i:s');
            NepaliDate::parse('2082-07-15T10:20:30+05:45');
        }
        $elapsedMs = (hrtime(true) - $start) / 1e6;

        // ~60 ms on a laptop (was ~170 ms). Loose bound for slow CI.
        expect($elapsedMs)->toBeLessThan(500);
    });
});
