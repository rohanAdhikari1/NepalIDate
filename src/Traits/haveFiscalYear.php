<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Traits;

use RohanAdhikari\NepaliDate\Fiscal\FiscalPeriod;
use RohanAdhikari\NepaliDate\Fiscal\FiscalYear;
use RohanAdhikari\NepaliDate\NepaliDateInterface;

trait haveFiscalYear
{
    /**
     * The fiscal year of this date, in this date's timezone.
     */
    public function fiscalYear(): FiscalYear
    {
        return FiscalYear::of($this->getFiscalYear(), $this->timezone);
    }

    /**
     * BS year in which the fiscal year started: 2083 for 2083/84.
     */
    public function getFiscalYear(): int
    {
        return $this->month >= FiscalYear::FIRST_MONTH ? $this->year : $this->year - 1;
    }

    /**
     * Month within the fiscal year: 1 = Shrawan, 12 = Ashadh.
     */
    public function getFiscalMonth(): int
    {
        return ($this->month - FiscalYear::FIRST_MONTH + 12) % 12 + 1;
    }

    /**
     * Quarter within the fiscal year (1-4). {@see getQuarter()} is the calendar quarter.
     */
    public function getFiscalQuarter(): int
    {
        return intdiv($this->getFiscalMonth() - 1, 3) + 1;
    }

    /**
     * Four-month period within the fiscal year (1-3).
     */
    public function getFiscalChaumasik(): int
    {
        return intdiv($this->getFiscalMonth() - 1, 4) + 1;
    }

    public function getLocaleFiscalYear(): string
    {
        return $this->fiscalYear()->label($this->getLocale());
    }

    public function getLocaleFiscalQuarter(): string
    {
        return $this->convertNumberToLocale($this->getFiscalQuarter());
    }

    public function isSameFiscalYear(NepaliDateInterface|string $date): bool
    {
        return $this->getFiscalYear() === $this->fiscalOf($date)->getFiscalYear();
    }

    public function isSameFiscalQuarter(NepaliDateInterface|string $date): bool
    {
        return $this->isSameFiscalYear($date)
            && $this->getFiscalQuarter() === $this->fiscalOf($date)->getFiscalQuarter();
    }

    public function startOfFiscalYear(): static
    {
        return $this->moveTo($this->fiscalYear()->start());
    }

    public function endOfFiscalYear(): static
    {
        return $this->moveTo($this->fiscalYear()->end());
    }

    public function startOfFiscalQuarter(): static
    {
        return $this->moveTo($this->fiscalQuarterPeriod()->start());
    }

    public function endOfFiscalQuarter(): static
    {
        return $this->moveTo($this->fiscalQuarterPeriod()->end());
    }

    public function startOfFiscalChaumasik(): static
    {
        return $this->moveTo($this->fiscalChaumasikPeriod()->start());
    }

    public function endOfFiscalChaumasik(): static
    {
        return $this->moveTo($this->fiscalChaumasikPeriod()->end());
    }

    private function fiscalQuarterPeriod(): FiscalPeriod
    {
        return $this->fiscalYear()->quarter($this->getFiscalQuarter());
    }

    private function fiscalChaumasikPeriod(): FiscalPeriod
    {
        return $this->fiscalYear()->chaumasik($this->getFiscalChaumasik());
    }

    private function fiscalOf(NepaliDateInterface|string $date): self
    {
        return $date instanceof self ? $date : static::parse(is_string($date) ? $date : $date->format('Y-m-d'));
    }

    /**
     * Sets every field at once, so overflow bounds and a 32nd day cannot interfere.
     */
    private function moveTo(NepaliDateInterface $target): static
    {
        $instance = $this->castInstance();
        $instance->year = $target->getYear();
        $instance->month = $target->getMonth();
        $instance->day = $target->getDay();
        $instance->hour = $target->getHour();
        $instance->minute = $target->getMinute();
        $instance->second = $target->getSecond();
        $instance->setDayOfWeek();

        return $instance;
    }
}
