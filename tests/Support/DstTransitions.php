<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Upcoming clock changes for date-sensitive tests.
 *
 * Bookings can only be made in the future, so a test that pins a calendar
 * date to a clock change stops working once that date has passed. These
 * helpers find the next clock change from today with
 * DateTimeZone::getTransitions().
 *
 * Expected UTC instants come from the transition offsets with plain
 * arithmetic. They never use PHP's own parsing of an ambiguous wall time, so
 * the tests still check the application against an independent answer.
 */
final class DstTransitions
{
    /**
     * The next autumn clock change ("fall back") in $timezone, at least two days ahead.
     *
     * The repeated hour runs on the venue's wall clock from `repeated_start`
     * for one hour. A wall time in that hour happens twice: first at the
     * offset before the change, then at the offset after it.
     *
     * @return array{date: string, repeated_start: string, offset_before: int, offset_after: int}
     */
    public static function nextFallBack(string $timezone, ?int $now = null): array
    {
        $from = ($now ?? time()) + 2 * 86400;
        $transitions = (new \DateTimeZone($timezone))->getTransitions($from, $from + 400 * 86400);
        // Entry 0 states the offset in force at $from. Each later entry is a change.
        for ($i = 1, $count = count($transitions); $i < $count; $i++) {
            $before = $transitions[$i - 1]['offset'];
            $after = $transitions[$i]['offset'];
            if ($after < $before) {
                if ($before - $after !== 3600) {
                    throw new \RuntimeException("Expected a one-hour fall-back in {$timezone}.");
                }
                $repeatedStart = gmdate('Y-m-d H:i:s', $transitions[$i]['ts'] + $after);

                return [
                    'date' => substr($repeatedStart, 0, 10),
                    'repeated_start' => $repeatedStart,
                    'offset_before' => $before,
                    'offset_after' => $after,
                ];
            }
        }
        throw new \RuntimeException("No fall-back transition within 400 days in {$timezone}.");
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

    private static function naive(string $wall): int
    {
        $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $wall, new \DateTimeZone('UTC'));
        if ($time === false) {
            throw new \InvalidArgumentException("Not a 'Y-m-d H:i:s' wall time: {$wall}");
        }

        return $time->getTimestamp();
    }
}
