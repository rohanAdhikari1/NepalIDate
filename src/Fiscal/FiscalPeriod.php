<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Fiscal;

use DateTimeInterface;
use DateTimeZone;
use RohanAdhikari\NepaliDate\Constants\Calendar;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;
use RohanAdhikari\NepaliDate\NepaliDateInterface;

/**
 * An immutable run of whole BS months: a fiscal month, quarter, chaumasik or year.
 */
class FiscalPeriod
{
    /**
     * @internal use {@see FiscalYear} to create periods
     *
     * @param  int  $year  BS year of the first month
     * @param  int  $month  First BS month (1-12)
     * @param  int  $monthCount  Number of months
     * @param  int  $number  Position of the period inside its fiscal year, from 1
     */
    public function __construct(
        protected readonly int $year,
        protected readonly int $month,
        protected readonly int $monthCount,
        protected readonly int $number,
        protected readonly DateTimeZone $timezone,
    ) {}

    public function number(): int
    {
        return $this->number;
    }

    public function timezone(): DateTimeZone
    {
        return $this->timezone;
    }

    /**
     * First day of the period at 00:00:00.
     */
    public function start(): NepaliDateImmutable
    {
        return new NepaliDateImmutable($this->year, $this->month, 1, 0, 0, 0, $this->timezone);
    }

    /**
     * Last day of the period at 23:59:59.
     */
    public function end(): NepaliDateImmutable
    {
        [$year, $month] = $this->monthAt($this->monthCount - 1);

        return new NepaliDateImmutable($year, $month, Calendar::getDaysInBSMonth($year, $month), 23, 59, 59, $this->timezone);
    }

    public function startAd(): DateTimeInterface
    {
        return $this->start()->toAd();
    }

    public function endAd(): DateTimeInterface
    {
        return $this->end()->toAd();
    }

    public function days(): int
    {
        return $this->dayNumber($this->end()) - $this->dayNumber($this->start()) + 1;
    }

    /**
     * Whether the moment falls inside the period, in the period's timezone.
     */
    public function contains(NepaliDateInterface|DateTimeInterface|string $date): bool
    {
        $timestamp = $this->timestamp($date);

        return $timestamp >= $this->start()->getTimestamp() && $timestamp <= $this->end()->getTimestamp();
    }

    /**
     * Days from the start up to and including $date (default now): 0 before the period, days() after it.
     */
    public function elapsedDays(NepaliDateInterface|DateTimeInterface|string|null $date = null): int
    {
        $timestamp = $date === null ? time() : $this->timestamp($date);
        if ($timestamp < $this->start()->getTimestamp()) {
            return 0;
        }
        if ($timestamp > $this->end()->getTimestamp()) {
            return $this->days();
        }

        $local = NepaliDateImmutable::fromTimestamp($timestamp, $this->timezone);

        return $this->dayNumber($local) - $this->dayNumber($this->start()) + 1;
    }

    /**
     * Days left after $date (default now).
     */
    public function remainingDays(NepaliDateInterface|DateTimeInterface|string|null $date = null): int
    {
        return $this->days() - $this->elapsedDays($date);
    }

    /**
     * The months of the period, in order.
     *
     * @return list<FiscalPeriod>
     */
    public function months(): array
    {
        return $this->split(1);
    }

    /**
     * @return list<FiscalPeriod>
     */
    protected function split(int $monthsEach): array
    {
        $periods = [];
        for ($offset = 0; $offset < $this->monthCount; $offset += $monthsEach) {
            [$year, $month] = $this->monthAt($offset);
            // Months are numbered within the fiscal year (Shrawan = 1), whatever period they come from.
            $number = $monthsEach === 1 ? ($month + 8) % 12 + 1 : intdiv($offset, $monthsEach) + 1;
            $periods[] = new FiscalPeriod($year, $month, $monthsEach, $number, $this->timezone);
        }

        return $periods;
    }

    /**
     * @return array{int,int} [BS year, BS month]
     */
    private function monthAt(int $offset): array
    {
        $index = $this->month - 1 + $offset;

        return [$this->year + intdiv($index, 12), $index % 12 + 1];
    }

    private function timestamp(NepaliDateInterface|DateTimeInterface|string $date): int
    {
        return is_string($date)
            ? $this->parseLocal($date)->getTimestamp()
            : $date->getTimestamp();
    }

    /**
     * A string without its own timezone is read as local to the period.
     */
    private function parseLocal(string $date): NepaliDateImmutable
    {
        $default = NepaliDateImmutable::getDefaultTimeZoneName();
        NepaliDateImmutable::setDefaultTimeZoneName($this->timezone->getName());
        try {
            return NepaliDateImmutable::parse($date);
        } finally {
            NepaliDateImmutable::setDefaultTimeZoneName($default);
        }
    }

    private function dayNumber(NepaliDateInterface $date): int
    {
        return Calendar::bsDayNumber($date->getYear(), $date->getMonth(), $date->getDay());
    }
}
