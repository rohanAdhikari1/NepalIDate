<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Laravel\Blade;

use Illuminate\Support\Facades\Blade;
use RohanAdhikari\NepaliDate\Fiscal\FiscalYear;
use RohanAdhikari\NepaliDate\Laravel\Database\FiscalQueries;
use RohanAdhikari\NepaliDate\Laravel\ServiceProvider;
use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateInterface;

/**
 * Registers Blade echo directives
 *
 * @see ServiceProvider
 */
class BladeDirectives
{
    public static function register(): void
    {
        static::registerDirectives();
        static::registerConditionals();
    }

    protected static function registerDirectives(): void
    {
        // @nepaliDate($date, $format = null) — defaults to FORMAT_DATE_YMD
        Blade::directive('nepaliDate', function (string $expression) {
            return "<?php echo e(\RohanAdhikari\NepaliDate\Laravel\Blade\BladeDirectives::formatDate({$expression})); ?>";
        });

        // @nepaliDateTime($date, $format = null) — defaults to FORMAT_DATETIME_24_FULL
        Blade::directive('nepaliDateTime', function (string $expression) {
            return "<?php echo e(\RohanAdhikari\NepaliDate\Laravel\Blade\BladeDirectives::formatDateTime({$expression})); ?>";
        });

        // @nepaliNow($format = null) — current Nepali date/time
        Blade::directive('nepaliNow', function (string $expression) {
            return "<?php echo e(\RohanAdhikari\NepaliDate\Laravel\Blade\BladeDirectives::formatNow({$expression})); ?>";
        });

        // @nepaliNumber($number) — English digits to Nepali numerals
        Blade::directive('nepaliNumber', function (string $expression) {
            return "<?php echo e(\RohanAdhikari\NepaliDate\NepaliNumbers::convertToNepali({$expression})); ?>";
        });

        // @nepaliCurrency($amount, $symbol = true, $only = false, $format = true, $locale = 'np')
        Blade::directive('nepaliCurrency', function (string $expression) {
            return "<?php echo e(\RohanAdhikari\NepaliDate\NepaliNumbers::getNepaliCurrency({$expression})); ?>";
        });

        // @nepaliFiscalYear($date = null, $locale = null) — fiscal year label, e.g. 2083/84
        Blade::directive('nepaliFiscalYear', function (string $expression) {
            return "<?php echo e(\RohanAdhikari\NepaliDate\Laravel\Blade\BladeDirectives::fiscalYear({$expression})); ?>";
        });

        // @nepaliFiscalQuarter($date = null, $locale = null) — fiscal quarter 1-4 (Shrawan = 1)
        Blade::directive('nepaliFiscalQuarter', function (string $expression) {
            return "<?php echo e(\RohanAdhikari\NepaliDate\Laravel\Blade\BladeDirectives::fiscalQuarter({$expression})); ?>";
        });

        // @nepaliFiscalChaumasik($date = null, $locale = null) — four-month period 1-3
        Blade::directive('nepaliFiscalChaumasik', function (string $expression) {
            return "<?php echo e(\RohanAdhikari\NepaliDate\Laravel\Blade\BladeDirectives::fiscalChaumasik({$expression})); ?>";
        });
    }

    protected static function registerConditionals(): void
    {
        // @nepaliWeekend($date = null) ... @elsenepaliWeekend ... @endnepaliWeekend
        Blade::if('nepaliWeekend', function (mixed $date = null): bool {
            return static::resolve($date)->isWeekend();
        });

        // @nepaliToday($date = null) ... @endnepaliToday
        Blade::if('nepaliToday', function (mixed $date = null): bool {
            return static::resolve($date)->isToday();
        });

        // @nepaliFuture($date = null) ... @endnepaliFuture
        Blade::if('nepaliFuture', function (mixed $date = null): bool {
            return static::resolve($date)->isFuture();
        });

        // @nepaliPast($date = null) ... @endnepaliPast
        Blade::if('nepaliPast', function (mixed $date = null): bool {
            return static::resolve($date)->isPast();
        });

        // @nepaliInFiscalYear($date = null, $year = null) ... @endnepaliInFiscalYear — $year defaults to the current one
        Blade::if('nepaliInFiscalYear', function (mixed $date = null, FiscalYear|int|string|null $year = null): bool {
            return static::inFiscalYear($date, $year);
        });

        // @nepaliInFiscalQuarter($date, $quarter, $year = null) ... @endnepaliInFiscalQuarter
        Blade::if('nepaliInFiscalQuarter', function (mixed $date, int $quarter, FiscalYear|int|string|null $year = null): bool {
            return static::inFiscalQuarter($date, $quarter, $year);
        });
    }

    /**
     * Fiscal year label of the date ("2083/84"), in $locale or else the date's own locale.
     */
    public static function fiscalYear(mixed $date = null, ?string $locale = null): string
    {
        $date = static::resolveFiscal($date);

        return $date->fiscalYear()->label($locale ?? $date->getLocale());
    }

    public static function fiscalQuarter(mixed $date = null, ?string $locale = null): string
    {
        $date = static::resolveFiscal($date);

        return $date->convertNumberToLocale($date->getFiscalQuarter(), $locale);
    }

    public static function fiscalChaumasik(mixed $date = null, ?string $locale = null): string
    {
        $date = static::resolveFiscal($date);

        return $date->convertNumberToLocale($date->getFiscalChaumasik(), $locale);
    }

    /**
     * Whether the date falls in the fiscal year (default: the current one), judged by its own BS date.
     */
    public static function inFiscalYear(mixed $date = null, FiscalYear|int|string|null $year = null): bool
    {
        return static::resolveFiscal($date)->getFiscalYear() === FiscalQueries::resolve($year)->startYear();
    }

    public static function inFiscalQuarter(mixed $date, int $quarter, FiscalYear|int|string|null $year = null): bool
    {
        $fiscalYear = FiscalQueries::resolve($year);
        // Throws for a quarter outside 1-4 instead of quietly never matching.
        $fiscalYear->quarter($quarter);
        $date = static::resolveFiscal($date);

        return $date->getFiscalYear() === $fiscalYear->startYear()
            && $date->getFiscalQuarter() === $quarter;
    }

    public static function formatDate(mixed $date = null, ?string $format = null): string
    {
        return static::resolve($date)->format($format ?? NepaliDateInterface::FORMAT_DATE_YMD);
    }

    public static function formatDateTime(mixed $date = null, ?string $format = null): string
    {
        return static::resolve($date)->format($format ?? NepaliDateInterface::FORMAT_DATETIME_24_FULL);
    }

    public static function formatNow(?string $format = null): string
    {
        return NepaliDate::now()->format($format ?? NepaliDateInterface::FORMAT_DATETIME_24_FULL);
    }

    /**
     * Resolve a NepaliDate/Carbon/DateTime/string/null value into a NepaliDateInterface instance.
     */
    protected static function resolve(mixed $date): NepaliDateInterface
    {
        if ($date instanceof NepaliDateInterface) {
            return $date;
        }

        return NepaliDate::make(is_scalar($date) && ! is_int($date) ? (string) $date : $date);
    }

    /**
     * The fiscal helpers live on NepaliDate, not on NepaliDateInterface.
     */
    protected static function resolveFiscal(mixed $date): NepaliDate
    {
        $date = static::resolve($date);

        return $date instanceof NepaliDate ? $date : NepaliDate::fromInstance($date);
    }
}
