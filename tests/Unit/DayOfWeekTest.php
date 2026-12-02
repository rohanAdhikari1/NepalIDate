<?php

use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;

describe('day of week', function () {
    it('can be read as a property and a method', function (string $class) {
        // 15 Kartik 2082 is a Saturday.
        $date = new $class(2082, 7, 15);

        expect($date->dayOfWeek)->toBe(7)
            ->and($date->getDayOfWeek())->toBe(7)
            ->and($date->weekDay)->toBe(7)
            ->and($date->getWeekDay())->toBe(7);
    })->with([NepaliDate::class, NepaliDateImmutable::class]);

    it('follows the date as it changes', function () {
        $date = new NepaliDate(2082, 7, 15);

        expect($date->addDay()->dayOfWeek)->toBe(1)
            ->and($date->setDay(20)->dayOfWeek)->toBe(5)
            ->and($date->addDays(1000)->dayOfWeek)->toBe((int) $date->toAd()->format('w') + 1);
    });
});
