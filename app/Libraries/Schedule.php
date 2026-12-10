<?php

namespace App\Libraries;

use DateTimeImmutable;

final class Schedule
{
    public const OPEN = 8 * 60;
    public const CLOSE = 18 * 60;
    public const STEP = 15;

    // Preset keys are still accepted in previously shared links and forms.
    public const SLOTS = [
        '08-10' => ['08:00:00', '10:00:00'],
        '10-12' => ['10:00:00', '12:00:00'],
        '14-16' => ['14:00:00', '16:00:00'],
        '16-18' => ['16:00:00', '18:00:00'],
        '08-12' => ['08:00:00', '12:00:00'],
        '14-18' => ['14:00:00', '18:00:00'],
    ];

    public static function day(?string $value): ?DateTimeImmutable
    {
        if ($value === null || ! preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    public static function earliestBookingDate(?DateTimeImmutable $today = null): DateTimeImmutable
    {
        // Leave two full calendar days between the request date and the booking date.
        return ($today ?? new DateTimeImmutable('today'))->modify('+3 days');
    }

    public static function label(string $start, string $end): string
    {
        return substr($start, 0, 5) . ' – ' . substr($end, 0, 5);
    }

    public static function clock(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public static function validRange(mixed $start, mixed $end): bool
    {
        return is_string($start) && is_string($end)
            && preg_match('/^\d{2}:(?:00|15|30|45)$/D', $start)
            && preg_match('/^\d{2}:(?:00|15|30|45)$/D', $end)
            && $start >= self::clock(self::OPEN)
            && $start < $end
            && $end <= self::clock(self::CLOSE);
    }

    public static function timeline(array $bookings): array
    {
        $counts = ['Available' => 0, 'Booked' => 0, 'Pending' => 0];
        $periods = [];
        for ($start = self::OPEN; $start < self::CLOSE; $start = $end) {
            $end = $start + self::STEP;
            $state = self::state($bookings, self::clock($start) . ':00', self::clock($end) . ':00');
            $counts[$state]++;
            $last = array_key_last($periods);
            if ($last !== null && $periods[$last]['state'] === $state) {
                $periods[$last]['end'] = $end;
            } else {
                $periods[] = ['start' => $start, 'end' => $end, 'state' => $state];
            }
        }

        return compact('counts', 'periods');
    }

    public static function states(array $bookings): array
    {
        $states = [];
        foreach (self::SLOTS as $slot => [$start, $end]) {
            $states[$slot] = self::state($bookings, $start, $end);
        }

        return $states;
    }

    private static function state(array $bookings, string $start, string $end): string
    {
        $state = 'Available';
        foreach ($bookings as $booking) {
            if ($booking['starts_at'] >= $end || $booking['ends_at'] <= $start) {
                continue;
            }
            if ($booking['status'] === 'Approved') {
                return 'Booked';
            }
            if ($booking['status'] === 'Pending') {
                $state = 'Pending';
            }
        }

        return $state;
    }
}
