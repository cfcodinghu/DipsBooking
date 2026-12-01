<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Upcoming clock changes and ordinary days for date-sensitive tests.
 *
 * Bookings can only be made in the future, so a test that pins a calendar
 * date stops working once that date has passed. These helpers derive the
 * dates from today with DateTimeZone::getTransitions().
 *
 * Expected UTC instants come from the transition offsets with plain
 * arithmetic. They never use PHP's own parsing of an ambiguous or skipped
 * wall time, so the tests still check the application against an
 * independent answer.
 *
 * "Today" is the current time unless the DST_TEST_TODAY environment variable
 * holds a 'Y-m-d' date, which simulates another day without touching the
 * system clock. The application still uses the real clock, so a simulated
 * day must not lie in the past.
 */
final class DstTransitions
{
    /**
     * The next autumn clock change ("fall back") in $timezone, at least $minDaysAhead days ahead.
     *
     * The repeated hour runs on the venue's wall clock from `repeated_start`
     * for one hour. A wall time in that hour happens twice: first at the
     * offset before the change, then at the offset after it.
     *
     * @return array{date: string, repeated_start: string, offset_before: int, offset_after: int}
     */
    public static function nextFallBack(string $timezone, int $minDaysAhead = 3, ?int $now = null): array
    {
        [$ts, $before, $after] = self::nextTransition($timezone, false, $minDaysAhead, $now);
        $repeatedStart = gmdate('Y-m-d H:i:s', $ts + $after);

        return ['date' => substr($repeatedStart, 0, 10), 'repeated_start' => $repeatedStart, 'offset_before' => $before, 'offset_after' => $after];
    }

    /**
     * The next spring clock change ("spring forward") in $timezone, at least $minDaysAhead days ahead.
     *
     * The skipped hour runs on the venue's wall clock from `skipped_start`
     * for one hour. A wall time in that hour never happens.
     *
     * @return array{date: string, skipped_start: string, offset_before: int, offset_after: int}
     */
    public static function nextSpringForward(string $timezone, int $minDaysAhead = 3, ?int $now = null): array
    {
        [$ts, $before, $after] = self::nextTransition($timezone, true, $minDaysAhead, $now);
        $skippedStart = gmdate('Y-m-d H:i:s', $ts + $before);

        return ['date' => substr($skippedStart, 0, 10), 'skipped_start' => $skippedStart, 'offset_before' => $before, 'offset_after' => $after];
    }

    /**
     * An ordinary day: the first ISO weekday $weekday (1 = Monday … 7 = Sunday)
     * at least $leadDays days ahead, where neither the day nor the same weekday
     * one week later (a reschedule target) lies within two days of a clock
     * change in $timezone.
     *
     * @return array{date: string, offset: int}
     */
    public static function nextOrdinaryDay(string $timezone, int $weekday, int $leadDays = 70, ?int $now = null): array
    {
        $zone = new \DateTimeZone($timezone);
        $day = self::naive(gmdate('Y-m-d', self::today($now) + $leadDays * 86400) . ' 00:00:00');
        $day += ((($weekday - (int) gmdate('N', $day)) % 7 + 7) % 7) * 86400;
        for ($attempt = 0; $attempt < 60; $attempt++, $day += 7 * 86400) {
            // Wall dates read as UTC are within a day of the real instants; widen by one day each side.
            $transitions = $zone->getTransitions($day - 3 * 86400, $day + 10 * 86400);
            if (count($transitions) === 1) {
                return ['date' => gmdate('Y-m-d', $day), 'offset' => $transitions[0]['offset']];
            }
        }
        throw new \RuntimeException("No ordinary weekday {$weekday} found in {$timezone}.");
    }

    /** Shift a naive wall-clock value ('Y-m-d H:i:s') by whole minutes, ignoring any timezone. */
    public static function wall(string $wall, int $minutes): string
    {
        return gmdate('Y-m-d H:i:s', self::naive($wall) + $minutes * 60);
    }

    /** The UTC instant ('Y-m-d\TH:i:s\Z') of a wall-clock value read at a fixed UTC offset in seconds. */
    public static function utc(string $wall, int $offset): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', self::naive($wall) - $offset);
    }

    /** @return array{int, int, int} transition timestamp, offset before, offset after */
    private static function nextTransition(string $timezone, bool $spring, int $minDaysAhead, ?int $now): array
    {
        $from = self::today($now) + $minDaysAhead * 86400;
        $transitions = (new \DateTimeZone($timezone))->getTransitions($from, $from + 400 * 86400);
        // Entry 0 states the offset in force at $from. Each later entry is a change.
        for ($i = 1, $count = count($transitions); $i < $count; $i++) {
            $before = $transitions[$i - 1]['offset'];
            $after = $transitions[$i]['offset'];
            if (($after > $before) === $spring && $after !== $before) {
                if (abs($after - $before) !== 3600) {
                    throw new \RuntimeException("Expected a one-hour clock change in {$timezone}.");
                }

                return [$transitions[$i]['ts'], $before, $after];
            }
        }
        throw new \RuntimeException("No clock change within 400 days in {$timezone}.");
    }

    private static function today(?int $now): int
    {
        if ($now !== null) {
            return $now;
        }
        $simulated = getenv('DST_TEST_TODAY');
        if ($simulated === false || $simulated === '') {
            return time();
        }
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $simulated, new \DateTimeZone('UTC'));
        if ($day === false || $day->format('Y-m-d') !== $simulated) {
            throw new \InvalidArgumentException("DST_TEST_TODAY must be a 'Y-m-d' date, got '{$simulated}'.");
        }
        if ($day->getTimestamp() < time() - 86400) {
            throw new \InvalidArgumentException('DST_TEST_TODAY must not be in the past: the application uses the real clock.');
        }

        return $day->getTimestamp();
    }

    private static function naive(string $wall): int
    {
        $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $wall, new \DateTimeZone('UTC'));
        if ($time === false) {
            throw new \InvalidArgumentException("Not a 'Y-m-d H:i:s' wall time: {$wall}");
        }

        return $time->getTimestamp();
    }
}
