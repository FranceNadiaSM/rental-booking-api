<?php

namespace App\Services;

use App\Exceptions\InsufficientAvailabilityException;
use App\Models\RentalListing;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(
        private readonly AvailabilityService $availability
    ) {}

    /**
     * Create a reservation inside a DB transaction with a row-level lock.
     *
     * The lockForUpdate() on the listing prevents race conditions when two
     * requests check availability for the same listing simultaneously.
     *
     * @throws InsufficientAvailabilityException
     */
    public function create(
        User $renter,
        int $listingId,
        string $startDate,
        string $endDate,
        int $quantity,
        ?string $notes = null
    ): Reservation {
        return DB::transaction(function () use ($renter, $listingId, $startDate, $endDate, $quantity, $notes) {
            $listing = RentalListing::lockForUpdate()->findOrFail($listingId);

            $availableUnits = $this->availability->getAvailableUnits($listing, $startDate, $endDate);

            if ($availableUnits < $quantity) {
                throw new InsufficientAvailabilityException(
                    requested: $quantity,
                    available: $availableUnits,
                    total: $listing->total_quantity
                );
            }

            $days       = Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1;
            $totalPrice = bcmul((string) $listing->price_per_day, (string) ($quantity * $days), 2);

            return Reservation::create([
                'rental_listing_id' => $listing->id,
                'renter_id'         => $renter->id,
                'start_date'        => $startDate,
                'end_date'          => $endDate,
                'quantity'          => $quantity,
                'price_per_day'     => $listing->price_per_day,
                'total_price'       => $totalPrice,
                'status'            => 'confirmed',
                'notes'             => $notes,
            ]);
        });
    }

    /**
     * Cancel a reservation, enforcing business rules.
     *
     * @throws \RuntimeException
     */
    public function cancel(Reservation $reservation, ?string $reason = null): Reservation
    {
        if (! $reservation->isCancellable()) {
            throw new \RuntimeException(
                'This reservation cannot be cancelled. It may have already started or been cancelled.'
            );
        }

        $reservation->cancel($reason);

        return $reservation->fresh();
    }

    /**
     * List reservations for the authenticated renter, paginated.
     */
    public function listForRenter(User $renter, int $perPage = 15)
    {
        return $renter->reservations()
            ->with('rentalListing.owner')
            ->latest()
            ->paginate($perPage);
    }
}
