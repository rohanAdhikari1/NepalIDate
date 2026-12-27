# Installation

## Requirements

- PHP 8.1 or newer
- Composer

## Install the package

```bash
composer require rohanadhikari/nepali-date
```

## Plain PHP

```php
require __DIR__ . '/vendor/autoload.php';

use RohanAdhikari\NepaliDate\NepaliDate;

echo NepaliDate::now()->format(NepaliDate::FORMAT_DATETIME_24_FULL);
```

## Laravel

Nothing to configure: the service provider is discovered automatically. Continue with [Laravel integration](../docs/LARAVEL.md).

## Next steps

- [Create dates](../docs/INITIALIZATION.md) from now, AD dates, timestamps or text
- [Format them](../docs/FORMATTING.md) in English or Nepali
