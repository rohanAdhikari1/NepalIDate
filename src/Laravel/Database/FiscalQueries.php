<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Laravel\Database;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Query\Builder;
use RohanAdhikari\NepaliDate\Fiscal\FiscalPeriod;
use RohanAdhikari\NepaliDate\Fiscal\FiscalYear;

/**
 * Fiscal-period query helpers for columns that store AD dates (whereFiscal*)
 * and for columns that store BS date strings (whereBsFiscal*).
 */
class FiscalQueries
{
    public static function register(): void
    {
        static::registerAd();
        static::registerBs();
    }

    protected static function registerAd(): void
    {
        // whereFiscalYear($column, $year = null, $storedTimezone = null)
        Builder::macro('whereFiscalYear', function (string $column, FiscalYear|int|string|null $year = null, ?string $storedTimezone = null) {
            /** @var Builder $this */
            return FiscalQueries::apply($this, $column, FiscalQueries::resolve($year), $storedTimezone);
        });

        // whereFiscalQuarter($column, $quarter, $year = null, $storedTimezone = null)
        Builder::macro('whereFiscalQuarter', function (string $column, int $quarter, FiscalYear|int|string|null $year = null, ?string $storedTimezone = null) {
            /** @var Builder $this */
            return FiscalQueries::apply($this, $column, FiscalQueries::resolve($year)->quarter($quarter), $storedTimezone);
        });

        // whereFiscalChaumasik($column, $chaumasik, $year = null, $storedTimezone = null)
        Builder::macro('whereFiscalChaumasik', function (string $column, int $chaumasik, FiscalYear|int|string|null $year = null, ?string $storedTimezone = null) {
            /** @var Builder $this */
            return FiscalQueries::apply($this, $column, FiscalQueries::resolve($year)->chaumasik($chaumasik), $storedTimezone);
        });
    }

    /**
     * BS columns hold calendar dates, so no timezone is involved.
     */
    protected static function registerBs(): void
    {
        // whereBsFiscalYear($column, $year = null)
        Builder::macro('whereBsFiscalYear', function (string $column, FiscalYear|int|string|null $year = null) {
            /** @var Builder $this */
            return FiscalQueries::applyBs($this, $column, FiscalQueries::resolve($year));
        });

        // whereBsFiscalQuarter($column, $quarter, $year = null)
        Builder::macro('whereBsFiscalQuarter', function (string $column, int $quarter, FiscalYear|int|string|null $year = null) {
            /** @var Builder $this */
            return FiscalQueries::applyBs($this, $column, FiscalQueries::resolve($year)->quarter($quarter));
        });

        // whereBsFiscalChaumasik($column, $chaumasik, $year = null)
        Builder::macro('whereBsFiscalChaumasik', function (string $column, int $chaumasik, FiscalYear|int|string|null $year = null) {
            /** @var Builder $this */
            return FiscalQueries::applyBs($this, $column, FiscalQueries::resolve($year)->chaumasik($chaumasik));
        });
    }

    public static function resolve(FiscalYear|int|string|null $year): FiscalYear
    {
        return match (true) {
            $year instanceof FiscalYear => $year,
            is_int($year) => FiscalYear::of($year),
            is_string($year) => FiscalYear::parse($year),
            default => FiscalYear::current(),
        };
    }

    /**
     * Half-open range (>= start, < next start), so the last day is whole for date and datetime columns.
     */
    public static function apply(Builder $query, string $column, FiscalPeriod $period, ?string $storedTimezone): Builder
    {
        [$from, $until] = self::bounds($period, $storedTimezone);

        return $query->where($column, '>=', $from)->where($column, '<', $until);
    }

    /**
     * @return array{string,string}
     */
    public static function bounds(FiscalPeriod $period, ?string $storedTimezone): array
    {
        $bound = function (int $timestamp) use ($period, $storedTimezone): string {
            $zone = $storedTimezone === null ? $period->timezone() : new DateTimeZone($storedTimezone);

            return (new DateTimeImmutable('@'.$timestamp))
                ->setTimezone($zone)
                ->format($storedTimezone === null ? 'Y-m-d' : 'Y-m-d H:i:s');
        };

        return [$bound($period->start()->getTimestamp()), $bound($period->end()->getTimestamp() + 1)];
    }

    /**
     * Same half-open range for a column of BS strings, compared as text.
     */
    public static function applyBs(Builder $query, string $column, FiscalPeriod $period): Builder
    {
        [$from, $until] = self::boundsBs($period);

        return $query->where($column, '>=', $from)->where($column, '<', $until);
    }

    /**
     * BS strings sort in date order when they start with a zero-padded Y-m-d in
     * English digits, which is how AsNepaliDate ('Y-m-d') and AsNepaliDateTime ('c')
     * store them. A datetime such as "2084-03-32T10:00:00+05:45" sorts after its own
     * date and before the next day's, so the same bounds cover date and datetime
     * strings, and a 32nd day needs no special case.
     *
     * @return array{string,string} [first day, first day after the period], as Y-m-d
     */
    public static function boundsBs(FiscalPeriod $period): array
    {
        $start = $period->start();
        $end = $period->end();
        [$nextYear, $nextMonth] = $end->getMonth() === 12
            ? [$end->getYear() + 1, 1]
            : [$end->getYear(), $end->getMonth() + 1];

        return [
            sprintf('%04d-%02d-01', $start->getYear(), $start->getMonth()),
            sprintf('%04d-%02d-01', $nextYear, $nextMonth),
        ];
    }
}
