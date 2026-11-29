<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Fiscal;

use DateTimeInterface;
use DateTimeZone;
use JsonSerializable;
use RohanAdhikari\NepaliDate\Constants\Calendar;
use RohanAdhikari\NepaliDate\Exceptions\InvalidNepaliDateLocale;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateFormatException;
use RohanAdhikari\NepaliDate\Exceptions\NepaliDateOutOfBoundsException;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;
use RohanAdhikari\NepaliDate\NepaliDateInterface;
use RohanAdhikari\NepaliDate\NepaliNumbers;

/**
 * A Nepali fiscal year (आर्थिक वर्ष): 1 Shrawan to the last day of Ashadh of the next BS year.
 */
final class FiscalYear extends FiscalPeriod implements JsonSerializable
{
    public const FIRST_MONTH = 4;

    public const MIN_YEAR = Calendar::START_YEAR_BS;

    /** 2100/01 would end in BS 2101, outside the supported range. */
    public const MAX_YEAR = Calendar::END_YEAR_BS - 1;

    public const TIMEZONE = 'Asia/Kathmandu';

    private function __construct(int $year, DateTimeZone $timezone)
    {
        parent::__construct($year, self::FIRST_MONTH, 12, 1, $timezone);
    }

    /**
     * The fiscal year starting on 1 Shrawan of $startYear: of(2083) is 2083/84.
     */
    public static function of(int $startYear, DateTimeZone|string $timezone = self::TIMEZONE): self
    {
        if ($startYear < self::MIN_YEAR || $startYear > self::MAX_YEAR) {
            throw new NepaliDateOutOfBoundsException("Invalid fiscal year: $startYear. Valid range is ".self::MIN_YEAR.' to '.self::MAX_YEAR.'.');
        }

        return new self($startYear, is_string($timezone) ? new DateTimeZone($timezone) : $timezone);
    }

    public static function current(DateTimeZone|string $timezone = self::TIMEZONE): self
    {
        return self::of(NepaliDateImmutable::now($timezone)->getFiscalYear(), $timezone);
    }

    /**
     * The fiscal year a moment falls in, judged by the calendar date in $timezone.
     */
    public static function from(NepaliDateInterface|DateTimeInterface $date, DateTimeZone|string $timezone = self::TIMEZONE): self
    {
        $local = NepaliDateImmutable::fromTimestamp($date->getTimestamp(), $timezone);

        return self::of($local->getFiscalYear(), $timezone);
    }

    /**
     * Reads 2083/84, 2083/084, 2083/2084 (or with "-"), in English or Nepali digits.
     */
    public static function parse(string $label, DateTimeZone|string $timezone = self::TIMEZONE): self
    {
        $text = NepaliNumbers::convertToEnglish(trim($label));
        if (preg_match('~^([0-9]{4})[/-]([0-9]{2,4})$~D', $text, $parts)) {
            $start = (int) $parts[1];
            if (substr((string) ($start + 1), -strlen($parts[2])) === $parts[2]) {
                return self::of($start, $timezone);
            }
        }

        throw new NepaliDateFormatException("Invalid fiscal year: '$label'. Expected two consecutive years such as 2083/84.");
    }

    public function startYear(): int
    {
        return $this->year;
    }

    public function endYear(): int
    {
        return $this->year + 1;
    }

    /**
     * "2083/84". Uses the global default locale unless one is given.
     */
    public function label(?string $locale = null): string
    {
        return $this->localize($this->year.'/'.substr((string) $this->endYear(), -2), $locale);
    }

    /**
     * "2083/2084".
     */
    public function fullLabel(?string $locale = null): string
    {
        return $this->localize($this->year.'/'.$this->endYear(), $locale);
    }

    /**
     * The AD years it spans: "2026/27".
     */
    public function labelAd(?string $locale = null): string
    {
        return $this->localize($this->startAd()->format('Y').'/'.$this->endAd()->format('y'), $locale);
    }

    public function next(): self
    {
        return self::of($this->year + 1, $this->timezone);
    }

    public function previous(): self
    {
        return self::of($this->year - 1, $this->timezone);
    }

    public function equals(self $other): bool
    {
        return $this->year === $other->year;
    }

    /**
     * Month by fiscal position: 1 = Shrawan, 12 = Ashadh.
     */
    public function month(int $number): FiscalPeriod
    {
        return $this->pick($this->months(), $number, 'month');
    }

    /**
     * Four 3-month quarters (त्रैमासिक), Q1 = Shrawan-Ashwin.
     *
     * @return list<FiscalPeriod>
     */
    public function quarters(): array
    {
        return $this->split(3);
    }

    public function quarter(int $number): FiscalPeriod
    {
        return $this->pick($this->quarters(), $number, 'quarter');
    }

    /**
     * Three 4-month periods (चौमासिक), the first = Shrawan-Kartik.
     *
     * @return list<FiscalPeriod>
     */
    public function chaumasiks(): array
    {
        return $this->split(4);
    }

    public function chaumasik(int $number): FiscalPeriod
    {
        return $this->pick($this->chaumasiks(), $number, 'chaumasik');
    }

    public function jsonSerialize(): string
    {
        return $this->label(NepaliDateInterface::ENGLISH);
    }

    public function __toString(): string
    {
        return $this->label(NepaliDateInterface::ENGLISH);
    }

    /**
     * @param  list<FiscalPeriod>  $periods
     */
    private function pick(array $periods, int $number, string $name): FiscalPeriod
    {
        return $periods[$number - 1]
            ?? throw new NepaliDateOutOfBoundsException("Invalid fiscal $name: $number. Valid range is 1 to ".count($periods).'.');
    }

    private function localize(string $text, ?string $locale): string
    {
        $locale ??= NepaliDate::getGlobalDefaultLocale();
        if (! NepaliDate::localeExists($locale)) {
            throw new InvalidNepaliDateLocale("Locale '{$locale}' does not exist.");
        }
        $converter = NepaliDate::getNumberConverter($locale);

        return $converter === null ? $text : $converter($text);
    }
}
