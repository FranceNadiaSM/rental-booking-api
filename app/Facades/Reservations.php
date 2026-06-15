<?php

namespace App\Facades;

use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Facade;

/**
 * @method static Reservation - create(User $renter, int $listingId, string $startDate, string $endDate, int $quantity, ?string $notes = null)
 * @method static Reservation - cancel(Reservation $reservation, ?string $reason = null)
 * @method static LengthAwarePaginator - listForRenter(User $renter, int $perPage = 15)
 *
 * @see ReservationService
 */
class Reservations extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ReservationService::class;
    }
}
