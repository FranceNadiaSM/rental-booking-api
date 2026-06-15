<?php

use App\Models\RentalListing;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AvailabilityService;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(AvailabilityService::class);
    $this->listing = RentalListing::factory()->create([
        'total_quantity'   => 3,
        'preparation_days' => 0,
    ]);
});

test('returns full quantity with no reservations', function () {
    expect($this->service->getAvailableUnits($this->listing, '2030-01-01', '2030-01-05'))->toBe(3);
});

test('subtracts confirmed reservations', function () {
    Reservation::factory()->create([
        'rental_listing_id' => $this->listing->id,
        'start_date' => '2030-02-01', 'end_date' => '2030-02-10',
        'quantity' => 2, 'status' => 'confirmed',
    ]);

    expect($this->service->getAvailableUnits($this->listing, '2030-02-05', '2030-02-08'))->toBe(1);
});

test('ignores cancelled reservations', function () {
    Reservation::factory()->cancelled()->create([
        'rental_listing_id' => $this->listing->id,
        'start_date' => '2030-03-01', 'end_date' => '2030-03-10',
        'quantity' => 3,
    ]);

    expect($this->service->getAvailableUnits($this->listing, '2030-03-05', '2030-03-08'))->toBe(3);
});

test('available units never go below zero', function () {
    Reservation::factory()->count(2)->create([
        'rental_listing_id' => $this->listing->id,
        'start_date' => '2030-04-01', 'end_date' => '2030-04-05',
        'quantity' => 2, 'status' => 'confirmed',
    ]);

    expect($this->service->getAvailableUnits($this->listing, '2030-04-01', '2030-04-05'))->toBe(0);
});

test('preparation_days blocks dates after reservation end', function () {
    $this->listing->update(['preparation_days' => 2]);

    Reservation::factory()->create([
        'rental_listing_id' => $this->listing->id,
        'start_date' => '2030-05-10', 'end_date' => '2030-05-15',
        'quantity' => 3, 'status' => 'confirmed',
    ]);

    // 16th and 17th still blocked by prep buffer
    expect($this->service->getAvailableUnits($this->listing, '2030-05-16', '2030-05-16'))->toBe(0);
    expect($this->service->getAvailableUnits($this->listing, '2030-05-17', '2030-05-17'))->toBe(0);
    // 18th is free
    expect($this->service->getAvailableUnits($this->listing, '2030-05-18', '2030-05-18'))->toBe(3);
});

test('monthly calendar has correct day count', function () {
    $calendar = $this->service->getMonthlyCalendar($this->listing, '2030-06');
    expect($calendar)->toHaveCount(30);
});

test('monthly calendar marks reserved days correctly', function () {
    Reservation::factory()->create([
        'rental_listing_id' => $this->listing->id,
        'start_date' => '2030-07-10', 'end_date' => '2030-07-15',
        'quantity' => 3, 'status' => 'confirmed',
    ]);

    $byDate = $this->service->getMonthlyCalendar($this->listing, '2030-07')->keyBy('date');

    expect($byDate['2030-07-10']['is_available'])->toBeFalse();
    expect($byDate['2030-07-15']['is_available'])->toBeFalse();
    expect($byDate['2030-07-16']['is_available'])->toBeTrue();
    expect($byDate['2030-07-01']['is_available'])->toBeTrue();
});

test('Availability facade resolves and works', function () {
    expect(\App\Facades\Availability::getAvailableUnits($this->listing, '2030-08-01', '2030-08-05'))
        ->toBe(3);
});
