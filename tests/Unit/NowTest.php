<?php

use RohanAdhikari\NepaliDate\NepaliDate;
use RohanAdhikari\NepaliDate\NepaliDateImmutable;
use RohanAdhikari\NepaliDate\NepaliDateInterface;

describe('now', function () {
    it('returns the current AD time in the timezone of the date', function (string $class, string $timezone) {
        $date = new $class(2082, 1, 1, 0, 0, 0, $timezone);
        $before = time();
        $now = $date->adNowWithSameTz();

        expect($now)->toBeInstanceOf(DateTimeInterface::class)
            ->and($now->getTimezone()->getName())->toBe($timezone)
            ->and($now->getTimestamp())->toBeGreaterThanOrEqual($before)->toBeLessThanOrEqual(time());
    })->with([NepaliDate::class, NepaliDateImmutable::class])->with(['Asia/Kathmandu', 'UTC', 'America/New_York', '-05:00']);

    it('tells past from future', function (string $class, string $timezone) {
        $past = $class::fromTimestamp(time() - 60, $timezone);
        $future = $class::fromTimestamp(time() + 60, $timezone);

        expect([$past->isPast(), $past->isNowOrPast(), $past->isFuture(), $past->isNowOrFuture()])->toBe([true, true, false, false])
            ->and([$future->isPast(), $future->isNowOrPast(), $future->isFuture(), $future->isNowOrFuture()])->toBe([false, false, true, true]);
    })->with([NepaliDate::class, NepaliDateImmutable::class])->with(['Asia/Kathmandu', 'UTC', 'America/New_York', '-05:00']);

    it('lets a subclass fix the current time', function () {
        $date = new class(2050, 1, 1) extends NepaliDate
        {
            public function nowWithSameTz(): NepaliDateInterface
            {
                return new NepaliDate(2050, 1, 1);
            }

            public function adNowWithSameTz(): DateTimeInterface
            {
                return $this->nowWithSameTz()->toAd();
            }
        };

        expect([$date->isToday(), $date->isPast(), $date->isFuture(), $date->isNowOrPast(), $date->isNowOrFuture()])
            ->toBe([true, false, false, true, true])
            ->and($date->addDays(1)->isFuture())->toBeTrue();
    });
});
