<?php

namespace App\Facades;

use App\Models\RentalListing;
use App\Models\User;
use App\Services\RentalListingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Facade;

/**
 * @method static LengthAwarePaginator - list(?string $category = null, int $perPage = 15)
 * @method static RentalListing - create(User $owner, array $data)
 * @method static RentalListing - update(RentalListing $listing, array $data)
 * @method static void - delete(RentalListing $listing)
 * @method static array - availabilityCalendar(RentalListing $listing, string $month)
 *
 * @see RentalListingService
 */
class RentalListings extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return RentalListingService::class;
    }
}
