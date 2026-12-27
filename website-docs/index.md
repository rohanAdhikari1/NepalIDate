---
description: Nepali (Bikram Sambat) dates for PHP and Laravel — conversion, formatting, parsing, arithmetic and fiscal years.
---

# NepaliDate

**NepaliDate** is a dependency-free PHP 8.1+ library for the Nepali calendar (Bikram Sambat / BS). It converts between AD and BS, and formats, parses, compares and changes Nepali dates with a fluent, Carbon-like API. Laravel support (Eloquent casts, validation rules and Blade directives) is built in.

> [!TIP]
> **[Try NepaliDate live](https://demo.rohan.info.np/nepali-date)**: convert dates, format them and explore fiscal years in your browser.

```php
use RohanAdhikari\NepaliDate\NepaliDate;

$today = NepaliDate::now();
echo $today->format('Y-m-d');          // e.g. 2082-08-21
echo $today->addDays(10)->toAd()->format('Y-m-d');
```

## What you can do

- **Convert** between AD and BS, including bulk conversion ([performance](../docs/PERFORMANCE.md))
- **Format and parse** dates with `date()`-style tokens, in English or Nepali ([formatting](../docs/FORMATTING.md))
- **Calculate**: add and subtract units, snap to the start or end of a day, month or year ([arithmetic](../docs/ARITHMETIC.md))
- **Fiscal years**: Nepal's fiscal year, quarters and chaumasiks ([fiscal year](../docs/FISCAL_YEAR.md))
- **Laravel**: casts, validation rules and Blade directives, auto-registered ([Laravel](../docs/LARAVEL.md))
- **Nepali numbers**: digits, currency and words ([Nepali numbers](../docs/NEPALINUMBERS.md))

> [!TIP]
> New here? Start with [Installation](installation.md), then [Creating dates](../docs/INITIALIZATION.md).

## Supported range

Dates from **BS 1900 to 2100**, and fiscal years **1900/01 to 2099/00**.
