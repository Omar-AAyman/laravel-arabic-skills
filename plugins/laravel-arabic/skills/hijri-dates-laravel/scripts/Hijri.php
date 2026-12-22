<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use IntlCalendar;
use IntlDateFormatter;
use InvalidArgumentException;

/**
 * Umm al-Qura (the official Saudi calendar) conversions using PHP's intl extension.
 * No package needed: requires ext-intl (enabled by default on most hosts).
 *
 *   Hijri::format(now(), 'd MMMM y')       // 13 رجب 1448
 *   Hijri::toGregorian(1446, 9, 1)         // CarbonImmutable 2025-03-01
 *   Hijri::fromGregorian('2025-03-01')     // ['year' => 1446, 'month' => 9, 'day' => 1]
 */
final class Hijri
{
    private const CALENDAR = '@calendar=islamic-umalqura';

    /**
     * Format a Gregorian date as a Hijri date with an ICU pattern.
     * Common patterns: 'd MMMM y' (13 رجب 1448), 'y/MM/dd' (1448/07/13), 'EEEE d MMMM y'.
     */
    public static function format(DateTimeInterface|string $date, string $pattern = 'd MMMM y', string $locale = 'ar', string $timezone = 'Asia/Riyadh'): string
    {
        $formatter = new IntlDateFormatter(
            $locale.self::CALENDAR,
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            $timezone,
            IntlDateFormatter::TRADITIONAL,
            $pattern,
        );

        return (string) $formatter->format(self::noon($date, $timezone)->getTimestamp());
    }

    /**
     * @return array{year: int, month: int, day: int}
     */
    public static function fromGregorian(DateTimeInterface|string $date, string $timezone = 'Asia/Riyadh'): array
    {
        $calendar = IntlCalendar::createInstance($timezone, 'en'.self::CALENDAR);
        $calendar->setTime(self::noon($date, $timezone)->getTimestamp() * 1000);

        return [
            'year' => $calendar->get(IntlCalendar::FIELD_YEAR),
            'month' => $calendar->get(IntlCalendar::FIELD_MONTH) + 1,
            'day' => $calendar->get(IntlCalendar::FIELD_DAY_OF_MONTH),
        ];
    }

    /**
     * Convert a Hijri date (month 1-12) to a Gregorian date.
     *
     * @throws InvalidArgumentException when the day does not exist in that month (e.g. 30 in a 29-day month)
     */
    public static function toGregorian(int $year, int $month, int $day, string $timezone = 'Asia/Riyadh'): CarbonImmutable
    {
        if (! self::isValid($year, $month, $day, $timezone)) {
            throw new InvalidArgumentException("{$year}-{$month}-{$day} is not a valid Umm al-Qura date.");
        }

        $calendar = self::calendarAt($year, $month, $day, $timezone);

        return CarbonImmutable::instance($calendar->toDateTime())->setTimezone($timezone)->startOfDay();
    }

    public static function isValid(int $year, int $month, int $day, string $timezone = 'Asia/Riyadh'): bool
    {
        if ($month < 1 || $month > 12 || $day < 1 || $day > 30) {
            return false;
        }

        $calendar = self::calendarAt($year, $month, $day, $timezone);

        return $calendar->get(IntlCalendar::FIELD_YEAR) === $year
            && $calendar->get(IntlCalendar::FIELD_MONTH) === $month - 1
            && $calendar->get(IntlCalendar::FIELD_DAY_OF_MONTH) === $day;
    }

    public static function daysInMonth(int $year, int $month, string $timezone = 'Asia/Riyadh'): int
    {
        return self::calendarAt($year, $month, 1, $timezone)->getActualMaximum(IntlCalendar::FIELD_DAY_OF_MONTH);
    }

    private static function calendarAt(int $year, int $month, int $day, string $timezone): IntlCalendar
    {
        $calendar = IntlCalendar::createInstance($timezone, 'en'.self::CALENDAR);
        $calendar->clear();
        // Field by field: works on PHP 8.2 (setDate() needs 8.3) without the 8.4 deprecation of set($y, $m, $d).
        $calendar->set(IntlCalendar::FIELD_YEAR, $year);
        $calendar->set(IntlCalendar::FIELD_MONTH, $month - 1);
        $calendar->set(IntlCalendar::FIELD_DAY_OF_MONTH, $day);
        $calendar->set(IntlCalendar::FIELD_HOUR_OF_DAY, 12);

        return $calendar;
    }

    /**
     * Noon avoids the date shifting by one when the server runs in UTC.
     */
    private static function noon(DateTimeInterface|string $date, string $timezone): CarbonImmutable
    {
        $carbon = is_string($date) ? CarbonImmutable::parse($date, $timezone) : CarbonImmutable::instance($date)->setTimezone($timezone);

        return $carbon->setTime(12, 0);
    }
}
