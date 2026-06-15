<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientAvailabilityException;
use App\Models\RentalListing;
use App\Facades\Reservations;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends BaseApiController
{
    protected string $model = Reservation::class;

    protected function storeRules(): array
    {
        return [
            'rental_listing_id' => ['required', 'integer', 'exists:rental_listings,id'],
            'start_date' => ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }


    /**
     * GET /reservations — list only the authenticated renter's reservations.
     */
    public function index(Request $request): JsonResponse
    {
        $reservations = Reservations::listForRenter($request->user());

        return $this->ok($reservations);
    }

    /**
     * POST /reservations — create with full availability check.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->storeRules());

        // Business rule: cannot reserve your own listing
        $listing = RentalListing::findOrFail($data['rental_listing_id']);

        if ($listing->owner_id === $request->user()->id) {
            return response()->json([
                'message' => 'You cannot reserve your own listing.',
                'errors'  => ['rental_listing_id' => ['You cannot reserve your own listing.']],
            ], 422);
        }

        // Business rule: quantity must not exceed total stock
        if ($data['quantity'] > $listing->total_quantity) {
            return response()->json([
                'message' => "Requested quantity ({$data['quantity']}) exceeds total stock ({$listing->total_quantity}).",
                'errors'  => ['quantity' => ["Exceeds total stock of {$listing->total_quantity}."]],
            ], 422);
        }

        try {
            $reservation = Reservations::create(
                renter: $request->user(),
                listingId: $listing->id,
                startDate: $data['start_date'],
                endDate: $data['end_date'],
                quantity: $data['quantity'],
                notes: $data['notes'] ?? null,
            );
        } catch (InsufficientAvailabilityException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors'  => ['availability' => $e->toArray()],
            ], 422);
        }

        return $this->ok($reservation->load('rentalListing'), 201);
    }

    /**
     * GET /reservations/{id} — Gate: only renter or listing owner.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $reservation = Reservation::with('rentalListing.owner')->findOrFail($id);

        gate_authorize('view-reservation', $reservation);

        return $this->ok($reservation);
    }

    /**
     * PATCH /reservations/{id}/cancel
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);

        gate_authorize('cancel-reservation', $reservation);

        $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $cancelled = Reservations::cancel($reservation, $request->cancellation_reason);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->ok($cancelled);
    }

    /**
     * Reservations are not updated — disable the inherited update().
     */
    public function update(Request $request, int $id): JsonResponse
    {
        return response()->json(['message' => 'Method not allowed.'], 405);
    }

    /**
     * Reservations are cancelled, not deleted — disable destroy().
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        return response()->json(['message' => 'Method not allowed. Use /cancel instead.'], 405);
    }
}
