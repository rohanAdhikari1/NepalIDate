# Nepali Fiscal Year in PHP and Laravel

Nepal's fiscal year (आर्थिक वर्ष) runs from **1 Shrawan to the last day of Ashadh** of the next BS year. Fiscal year 2083/84 starts on 1 Shrawan 2083. Supported years: **1900/01 to 2099/00**.

## How do I get the current Nepali fiscal year in PHP?

```php
use RohanAdhikari\NepaliDate\Fiscal\FiscalYear;

echo FiscalYear::current(); // e.g. 2083/84
```

`current()`, `of()`, `from()` and `parse()` use Nepal time (`Asia/Kathmandu`) whatever your app's timezone is. Pass another timezone as the last argument to change that.

## Create a fiscal year

```php
FiscalYear::of(2083);                         // 2083/84
FiscalYear::parse('2083/84');                 // also 2083/084, 2083/2084, 2083-84, २०८३/८४
FiscalYear::from(new DateTime('2026-11-29')); // from any AD or Nepali date
NepaliDate::parse('2083-08-13')->fiscalYear(); // in that date's own timezone
```

Years outside the range throw `NepaliDateOutOfBoundsException`; unreadable labels throw `NepaliDateFormatException`.

## Start, end and label

```php
$fy = FiscalYear::of(2083);

$fy->label();      // 2083/84
$fy->label('np');  // २०८३/८४
$fy->fullLabel();  // 2083/2084
$fy->labelAd();    // 2026/27

$fy->start();      // NepaliDateImmutable, 2083-04-01 00:00:00
$fy->end();        // last day of Ashadh 2084, 23:59:59
$fy->startAd();    // the same moments as AD dates
$fy->endAd();

$fy->next();       // 2084/85
$fy->previous();   // 2082/83
```

`label()` follows the global locale. Casting to string and JSON always give the English label.

## What are the quarters of the Nepali fiscal year?

| Quarter (त्रैमासिक) | Months                  |
| ------------------- | ----------------------- |
| Q1                  | Shrawan, Bhadra, Ashwin |
| Q2                  | Kartik, Mansir, Poush   |
| Q3                  | Magh, Falgun, Chaitra   |
| Q4                  | Baisakh, Jestha, Ashadh |

```php
foreach ($fy->quarters() as $quarter) {
    echo $quarter->number(), ': ', $quarter->start()->format('Y-m-d'), ' to ', $quarter->end()->format('Y-m-d');
}

$fy->quarter(2);   // Kartik to Poush
```

> [!IMPORTANT]
> `getQuarter()` is the **calendar** quarter (Baisakh = Q1). `getFiscalQuarter()` is the **fiscal** one (Shrawan = Q1).

## Chaumasik (four-month periods) and months

| Chaumasik (चौमासिक) | Months                           |
| ------------------- | -------------------------------- |
| 1                   | Shrawan, Bhadra, Ashwin, Kartik  |
| 2                   | Mansir, Poush, Magh, Falgun      |
| 3                   | Chaitra, Baisakh, Jestha, Ashadh |

```php
$fy->chaumasiks();   // all three
$fy->chaumasik(1);
$fy->months();       // twelve periods, Shrawan first
$fy->month(12);      // Ashadh
```

## Periods

Years, quarters, chaumasiks and months share these methods:

| Method                 | Returns                                                |
| ---------------------- | ------------------------------------------------------ |
| `start()`, `end()`     | First moment and last second, as `NepaliDateImmutable` |
| `startAd()`, `endAd()` | The same as AD dates                                   |
| `days()`               | Number of days                                         |
| `contains($date)`      | Whether the moment falls inside                        |
| `elapsedDays($date)`   | Days up to and including the date (default: now)       |
| `remainingDays($date)` | Days after the date (default: now)                     |
| `months()`             | The months inside it                                   |
| `number()`             | Its position in the fiscal year                        |

## From a Nepali date

```php
$date = new NepaliDate(2083, 8, 13);

$date->getFiscalYear();           // 2083
$date->getFiscalQuarter();        // 2
$date->getFiscalChaumasik();      // 2
$date->getFiscalMonth();          // 5
$date->getLocaleFiscalYear();     // 2083/84, in the date's locale
$date->isSameFiscalYear('2084-01-01');    // true
$date->isSameFiscalQuarter('2083-09-01'); // true
```

`startOfFiscalYear()`, `endOfFiscalYear()`, `startOfFiscalQuarter()`, `endOfFiscalQuarter()`, `startOfFiscalChaumasik()` and `endOfFiscalChaumasik()` work like the other [boundaries](./BOUNDARIES.md): they change a `NepaliDate` in place and return a copy of a `NepaliDateImmutable`.

## How do I filter by fiscal year in Laravel?

For columns that store **AD** dates:

```php
Invoice::query()->whereFiscalYear('issued_at')->get();                 // current fiscal year
Invoice::query()->whereFiscalYear('issued_at', '2083/84')->sum('total');
Invoice::query()->whereFiscalQuarter('issued_at', 2, '2083/84')->get();
Invoice::query()->whereFiscalChaumasik('issued_at', 1)->get();
```

The year can be a label, a start year or a `FiscalYear`. Start with `query()` so static analysis and your IDE see the builder.

> [!WARNING]
> Columns are assumed to hold **Nepal time** dates. Laravel stores datetimes in `app.timezone`, which is UTC by default, so pass it as the last argument. Otherwise rows within 5 h 45 min of a boundary are counted in the wrong period.

```php
Invoice::query()->whereFiscalYear('created_at', '2083/84', config('app.timezone'));
```

Leave it out for plain `date` columns.

## Validate a fiscal year in Laravel

```php
use RohanAdhikari\NepaliDate\Laravel\ValidationRule\FiscalYearRule;

$request->validate(['fiscal_year' => ['required', new FiscalYearRule]]);
```
