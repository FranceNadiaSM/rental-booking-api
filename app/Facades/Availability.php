<?php

namespace App\Facades;

use App\Models\RentalListing;
use App\Models\Reservation;
use App\Services\AvailabilityService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool - isAvailable(RentalListing $listing, string $startDate, string $endDate, int $quantity, ?int $excludeReservationId = null)
 * @method static int - getAvailableUnits(RentalListing $listing, string $startDate, string $endDate, ?int $excludeReservationId = null)
 * @method static int - getReservedUnitsInPeriod(RentalListing $listing, string $startDate, string $endDate, ?int $excludeReservationId = null)
 * @method static Collection getMonthlyCalendar(RentalListing $listing, string $month)
 *
 * @see AvailabilityService
 */
class Availability extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AvailabilityService::class;
    }
}
