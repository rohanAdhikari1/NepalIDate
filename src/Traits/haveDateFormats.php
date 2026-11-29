<?php

declare(strict_types=1);

namespace RohanAdhikari\NepaliDate\Traits;

use DateTimeInterface;

trait haveDateFormats
{
    public function format(string $format): string
    {
        $replacements = [];
        $adDate = null;

        // count_chars mode 3: each distinct byte of the format once, so a token is computed once.
        foreach (str_split(count_chars($format, 3)) as $token) {
            $value = $this->formatToken($token, $adDate);
            if ($value !== null) {
                $replacements[$token] = $value;
            }
        }

        return $replacements === [] ? $format : strtr($format, $replacements);
    }

    /**
     * Value for one format token, or null when the character is not a token.
     *
     * @param  DateTimeInterface|null  $adDate  AD equivalent, converted at most once per format() call
     */
    private function formatToken(string $token, ?DateTimeInterface &$adDate): ?string
    {
        return match ($token) {
            // Year
            'Y' => $this->getLocaleYear(),
            'y' => $this->getLocaleShortYear(),

            // Month
            'm' => $this->getLocaleTwoDigitMonth(),
            'n' => $this->getLocaleMonth(),
            'M' => $this->getLocaleShortMonthName(),
            'F' => $this->getLocaleMonthName(),

            // Day
            'd' => $this->getLocaleTwoDigitDay(),
            'j' => $this->getLocaleDay(),

            // Week Day
            'D' => $this->getLocaleShortWeekDayName(),
            'l' => $this->getLocaleWeekDayName(),
            // S  Needs implementation Ordinal suffix (Available sson)
            'w' => $this->getLocaleWeekDay(),

            // Time - 24-hour
            'H' => $this->getLocaleTwoDigitHour(),
            'G' => $this->getLocaleHour(),

            // Time - 12-hour
            'h' => $this->getLocaleTwoDigitShortHour(),
            'g' => $this->getLocaleShortHour(),
            'a' => strtolower($this->getLocaleMaridian()),
            'A' => $this->getLocaleMaridian(),

            // Minutes and seconds
            'i' => $this->getLocaleTwoDigitMinute(),
            's' => $this->getLocaleTwoDigitSecond(),

            // Timezone
            'e' => $this->timezone->getName(),
            'O' => ($adDate ??= $this->toAd())->format('O'), // +0530
            'P' => ($adDate ??= $this->toAd())->format('P'), // +05:30
            'Z' => ($adDate ??= $this->toAd())->format('Z'),

            // Formats
            'c' => sprintf(
                '%s-%s-%sT%s:%s:%s%s',
                $this->getLocaleYear(),
                $this->getLocaleTwoDigitMonth(),
                $this->getLocaleTwoDigitDay(),
                $this->getLocaleTwoDigitHour(),
                $this->getLocaleTwoDigitMinute(),
                $this->getLocaleTwoDigitSecond(),
                ($adDate ??= $this->toAd())->format('P')
            ),
            'r' => sprintf(
                '%s, %s %s %s %s:%s:%s %s',
                $this->getLocaleShortWeekDayName(),
                $this->getLocaleTwoDigitDay(),
                $this->getLocaleShortMonthName(),
                $this->getLocaleYear(),
                $this->getLocaleTwoDigitHour(),
                $this->getLocaleTwoDigitMinute(),
                $this->getLocaleTwoDigitSecond(),
                ($adDate ??= $this->toAd())->format('O')
            ),
            // ad timestamp
            'U' => (string) ($adDate ??= $this->toAd())->getTimestamp(),

            default => null,
        };
    }
}
