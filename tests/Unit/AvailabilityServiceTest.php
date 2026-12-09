<?php

namespace Tests\Unit;

use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Модульна перевірка алгоритму пікової зайнятості (без бази даних).
 */
class AvailabilityServiceTest extends TestCase
{
    private function b(string $in, string $out): array
    {
        return ['check_in' => $in, 'check_out' => $out];
    }

    public function test_peak_occupancy_counts_simultaneous_nights(): void
    {
        $service = new AvailabilityService;
        $from = Carbon::parse('2027-01-01');
        $to = Carbon::parse('2027-01-10');

        // 01–03 і 05–07 не перетинаються → пік 1, хоча обидва потрапляють у період.
        $this->assertSame(1, $service->peakOccupancy([$this->b('2027-01-01', '2027-01-03'), $this->b('2027-01-05', '2027-01-07')], $from, $to));

        // Три бронювання, що перетинаються в ніч 02.01 → пік 3.
        $this->assertSame(3, $service->peakOccupancy([
            $this->b('2027-01-01', '2027-01-03'),
            $this->b('2027-01-02', '2027-01-04'),
            $this->b('2027-01-02', '2027-01-03'),
        ], $from, $to));
    }

    public function test_checkout_day_is_free_for_next_check_in(): void
    {
        $service = new AvailabilityService;

        $this->assertSame(1, $service->peakOccupancy(
            [$this->b('2027-02-01', '2027-02-03'), $this->b('2027-02-03', '2027-02-05')],
            Carbon::parse('2027-02-01'),
            Carbon::parse('2027-02-06'),
        ));
    }

    public function test_bookings_outside_period_are_ignored(): void
    {
        $service = new AvailabilityService;

        $this->assertSame(0, $service->peakOccupancy(
            [$this->b('2027-03-01', '2027-03-05')],
            Carbon::parse('2027-03-05'),
            Carbon::parse('2027-03-08'),
        ));
    }
}
