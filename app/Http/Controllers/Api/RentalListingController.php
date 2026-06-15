<?php

namespace App\Http\Controllers\Api;

use App\Facades\RentalListings;
use App\Models\RentalListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RentalListingController extends BaseApiController
{
    protected string $model = RentalListing::class;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price_per_day' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'total_quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'preparation_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'category' => ['nullable', 'string', 'max:100'],
            'images' => ['nullable', 'array'],
            'images.*' => ['url'],
        ];
    }

    protected function updateRules(): array
    {
        // On update, all fields become optional (PATCH semantics)
        return collect($this->rules())
            ->map(fn($rules) => array_merge(['sometimes'], (array) $rules))
            ->merge(['is_active' => ['sometimes', 'boolean']])
            ->all();
    }

    protected function relations(): array
    {
        return ['owner'];
    }

    /**
     * GET /rental-listings
     * Adds optional ?category= filter and limits to active listings.
     */
    public function index(Request $request): JsonResponse
    {
        $listings = RentalListings::list($request->category);

        return $this->ok($listings);
    }

    /**
     * POST /rental-listings
     * Associates the listing with the authenticated owner.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $listing = RentalListings::create($request->user(), $data);

        return $this->ok($listing->load('owner'), 201);
    }

    /**
     * PUT /rental-listings/{id}
     * Gate authorisation: only the owner may update.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $listing = RentalListing::findOrFail($id);

        gate_authorize('update-listing', $listing);

        $data = $request->validate(array_merge($this->rules(), $this->updateRules()));
        $updated = RentalListings::update($listing, $data);

        return $this->ok($updated);
    }

    /**
     * DELETE /rental-listings/{id}
     * Gate authorisation: only the owner may delete.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $listing = RentalListing::findOrFail($id);

        gate_authorize('update-listing', $listing);

        RentalListings::delete($listing);

        return $this->message('Listing deleted successfully.');
    }

    /**
     * GET /rental-listings/{id}/availability?month=2030-06
     */
    public function availability(Request $request, int $id): JsonResponse
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $listing  = RentalListing::findOrFail($id);
        $month    = $request->input('month', now()->format('Y-m'));
        $calendar = RentalListings::availabilityCalendar($listing, $month);

        return $this->ok($calendar);
    }
}
