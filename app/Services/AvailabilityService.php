<?php

namespace App\Services;

use App\Models\RentalListing;
use App\Models\Reservation;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Check if the listing has enough units available for the requested period.
     */
    public function isAvailable(
        RentalListing $listing,
        string $startDate,
        string $endDate,
        int $quantity,
        ?int $excludeReservationId = null
    ): bool {
        return $this->getAvailableUnits($listing, $startDate, $endDate, $excludeReservationId) >= $quantity;
    }

    /**
     * Calculate how many units are free for the given period.
     *
     * Expands each existing reservation's range by preparation_days to
     * account for the cleaning/prep buffer between consecutive rentals.
     */
    public function getAvailableUnits(
        RentalListing $listing,
        string $startDate,
        string $endDate,
        ?int $excludeReservationId = null
    ): int {
        $reserved = $this->getReservedUnitsInPeriod($listing, $startDate, $endDate, $excludeReservationId);

        return max(0, $listing->total_quantity - $reserved);
    }

    /**
     * Sum reserved units that conflict with the period, honouring preparation_days.
     *
     * The search window is expanded by preparation_days on both sides so we
     * catch reservations whose buffer spills into our requested dates.
     *
     * Example: preparation_days = 2, existing reservation ends on the 10th →
     *   effectiveEnd = 12th → blocks any new start before the 13th.
     */
    public function getReservedUnitsInPeriod(
        RentalListing $listing,
        string $startDate,
        string $endDate,
        ?int $excludeReservationId = null
    ): int {
        $prep = $listing->preparation_days;

        $bufferedStart = Carbon::parse($startDate)->subDays($prep)->toDateString();
        $bufferedEnd   = Carbon::parse($endDate)->addDays($prep)->toDateString();

        $query = Reservation::query()
            ->forListing($listing->id)
            ->active()
            ->overlapping($bufferedStart, $bufferedEnd);

        if ($excludeReservationId) {
            $query->where('id', '!=', $excludeReservationId);
        }

        return (int) $query->sum('quantity');
    }

    /**
     * Build a day-by-day availability calendar for the given month (Y-m).
     *
     * Returns a Collection of arrays:
     *   ['date', 'available_units', 'reserved_units', 'is_available']
     */
    public function getMonthlyCalendar(RentalListing $listing, string $month): Collection
    {
        $startOfMonth = Carbon::parse($month)->startOfMonth();
        $endOfMonth   = Carbon::parse($month)->endOfMonth();
        $prep         = $listing->preparation_days;

        // Single query to fetch all reservations that could affect this month
        $reservations = Reservation::query()
            ->forListing($listing->id)
            ->active()
            ->overlapping(
                $startOfMonth->copy()->subDays($prep)->toDateString(),
                $endOfMonth->copy()->addDays($prep)->toDateString()
            )
            ->get(['start_date', 'end_date', 'quantity']);

        return collect(CarbonPeriod::create($startOfMonth, $endOfMonth))
            ->map(function (Carbon $date) use ($listing, $reservations, $prep) {
                $reserved = $reservations
                    ->filter(function (Reservation $r) use ($date, $prep) {
                        $effectiveStart = $r->start_date->copy()->subDays($prep);
                        $effectiveEnd   = $r->end_date->copy()->addDays($prep);

                        return $date->between($effectiveStart, $effectiveEnd);
                    })
                    ->sum('quantity');

                $available = max(0, $listing->total_quantity - $reserved);

                return [
                    'date'            => $date->toDateString(),
                    'available_units' => $available,
                    'reserved_units'  => (int) $reserved,
                    'is_available'    => $available > 0,
                ];
            });
    }
}
