<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Laravel\Database;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Query\Builder;
use RohanAdhikari\NepaliDate\Fiscal\FiscalPeriod;
use RohanAdhikari\NepaliDate\Fiscal\FiscalYear;

/**
 * Query helpers for columns that store AD dates.
 */
class FiscalQueries
{
    public static function register(): void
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
}
