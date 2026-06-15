<?php

namespace App\Services;

use App\Models\RentalListing;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RentalListingService
{
    public function __construct(
        private readonly AvailabilityService $availability
    ) {}

    public function list(?string $category = null, int $perPage = 15): LengthAwarePaginator
    {
        return RentalListing::query()
            ->active()
            ->with('owner')
            ->when($category, fn ($q) => $q->byCategory($category))
            ->paginate($perPage);
    }

    public function create(User $owner, array $data): RentalListing
    {
        return $owner->rentalListings()->create($data);
    }

    public function update(RentalListing $listing, array $data): RentalListing
    {
        $listing->update($data);

        return $listing->fresh('owner');
    }

    public function delete(RentalListing $listing): void
    {
        $listing->delete();
    }

    public function availabilityCalendar(RentalListing $listing, string $month): array
    {
        $calendar = $this->availability->getMonthlyCalendar($listing, $month);

        return [
            'rental_listing_id' => $listing->id,
            'total_quantity'    => $listing->total_quantity,
            'preparation_days'  => $listing->preparation_days,
            'month'             => $month,
            'calendar'          => $calendar->values(),
        ];
    }
}
