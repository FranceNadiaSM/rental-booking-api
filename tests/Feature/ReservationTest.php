<?php

use App\Models\RentalListing;
use App\Models\Reservation;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function listing(array $attrs = []): RentalListing
{
    return RentalListing::factory()->create(array_merge([
        'total_quantity'   => 2,
        'preparation_days' => 0,
        'price_per_day'    => 100.00,
        'is_active'        => true,
    ], $attrs));
}

function renter(): User
{
    return User::factory()->create();
}

function reserveFor(User $user, RentalListing $listing, string $start, string $end, int $qty = 1): \Illuminate\Testing\TestResponse
{
    return test()->actingAs($user)->postJson('/api/reservations', [
        'rental_listing_id' => $listing->id,
        'start_date'        => $start,
        'end_date'          => $end,
        'quantity'          => $qty,
    ]);
}

// ── Auth ──────────────────────────────────────────────────────────────────────

test('register returns user and token', function () {
    $this->postJson('/api/auth/register', [
        'name' => 'Test', 'email' => 'test@example.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertStatus(201)->assertJsonStructure(['data', 'token']);
});

test('login returns token', function () {
    $user = User::factory()->create(['password' => bcrypt('secret')]);

    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret'])
         ->assertOk()->assertJsonStructure(['token']);
});

test('wrong password returns 401', function () {
    $user = User::factory()->create(['password' => bcrypt('correct')]);

    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong'])
         ->assertStatus(401);
});

// ── RentalListing Gates ───────────────────────────────────────────────────────

test('non-owner cannot update a listing', function () {
    $owner   = renter();
    $other   = renter();
    $l       = listing(['owner_id' => $owner->id]);

    $this->actingAs($other)
         ->putJson("/api/rental-listings/{$l->id}", ['name' => 'Hack'])
         ->assertStatus(403);
});

test('owner can update their own listing', function () {
    $owner = renter();
    $l     = listing(['owner_id' => $owner->id]);

    $this->actingAs($owner)
         ->putJson("/api/rental-listings/{$l->id}", [
             'name' => 'Updated', 'description' => 'New desc',
             'price_per_day' => 50, 'total_quantity' => 1,
         ])
         ->assertOk()
         ->assertJsonPath('data.name', 'Updated');
});

test('non-owner cannot delete a listing', function () {
    $owner = renter();
    $other = renter();
    $l     = listing(['owner_id' => $owner->id]);

    $this->actingAs($other)->deleteJson("/api/rental-listings/{$l->id}")->assertStatus(403);
});

// ── Reservation: Happy Path ───────────────────────────────────────────────────

test('renter can create a reservation when units are available', function () {
    $l = listing(['total_quantity' => 2]);
    $r = renter();

    reserveFor($r, $l, '2030-06-01', '2030-06-05')
        ->assertStatus(201)
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.total_price', '500.00'); // 5 days * 100 * 1 unit
});

test('total price is correct for multiple units', function () {
    $l = listing(['price_per_day' => 50.00]);
    $r = renter();

    reserveFor($r, $l, '2030-07-01', '2030-07-04', 2)
        ->assertStatus(201)
        ->assertJsonPath('data.total_price', '400.00'); // 4 days * 50 * 2 units
});

// ── Reservation: Conflict Rules ───────────────────────────────────────────────

test('blocks when all units are taken', function () {
    $l  = listing(['total_quantity' => 1]);
    $r1 = renter();
    $r2 = renter();

    reserveFor($r1, $l, '2030-08-01', '2030-08-05')->assertStatus(201);
    reserveFor($r2, $l, '2030-08-03', '2030-08-07')
        ->assertStatus(422)
        ->assertJsonPath('errors.availability.available', 0);
});

test('allows reservation when partial units remain', function () {
    $l  = listing(['total_quantity' => 3]);
    $r1 = renter();
    $r2 = renter();

    reserveFor($r1, $l, '2030-09-01', '2030-09-05', 2)->assertStatus(201);
    reserveFor($r2, $l, '2030-09-01', '2030-09-05', 1)->assertStatus(201);
});

test('blocks when requested qty exceeds remaining', function () {
    $l  = listing(['total_quantity' => 2]);
    $r1 = renter();
    $r2 = renter();

    reserveFor($r1, $l, '2030-10-01', '2030-10-05', 1)->assertStatus(201);
    reserveFor($r2, $l, '2030-10-01', '2030-10-05', 2)
        ->assertStatus(422)
        ->assertJsonPath('errors.availability.available', 1)
        ->assertJsonPath('errors.availability.requested', 2);
});

// ── Preparation Days ──────────────────────────────────────────────────────────

test('preparation_days blocks adjacent start', function () {
    $l  = listing(['total_quantity' => 1, 'preparation_days' => 2]);
    $r1 = renter();
    $r2 = renter();

    reserveFor($r1, $l, '2030-11-01', '2030-11-05')->assertStatus(201);
    // Ends on 5th + 2 prep days → next allowed start is 8th; 6th must fail
    reserveFor($r2, $l, '2030-11-06', '2030-11-10')->assertStatus(422);
});

test('reservation after preparation buffer is allowed', function () {
    $l  = listing(['total_quantity' => 1, 'preparation_days' => 2]);
    $r1 = renter();
    $r2 = renter();

    reserveFor($r1, $l, '2030-11-01', '2030-11-05')->assertStatus(201);
    reserveFor($r2, $l, '2030-11-08', '2030-11-12')->assertStatus(201);
});

// ── Business Rules ────────────────────────────────────────────────────────────

test('owner cannot reserve their own listing', function () {
    $owner = renter();
    $l     = listing(['owner_id' => $owner->id]);

    reserveFor($owner, $l, '2030-12-01', '2030-12-05')
        ->assertStatus(422)
        ->assertJsonPath('errors.rental_listing_id.0', 'You cannot reserve your own listing.');
});

test('cannot reserve more units than total stock', function () {
    $l = listing(['total_quantity' => 2]);
    $r = renter();

    reserveFor($r, $l, '2030-12-01', '2030-12-05', 5)
        ->assertStatus(422)
        ->assertJsonStructure(['errors' => ['quantity']]);
});

test('past start date is rejected', function () {
    $l = listing();
    $r = renter();

    reserveFor($r, $l, '2020-01-01', '2020-01-05')
        ->assertStatus(422)
        ->assertJsonValidationErrors('start_date');
});

// ── Cancellation + Gates ──────────────────────────────────────────────────────

test('renter can cancel their own reservation', function () {
    $l = listing();
    $r = renter();

    $res = reserveFor($r, $l, '2030-12-10', '2030-12-15')->assertStatus(201);
    $id  = $res->json('data.id');

    $this->actingAs($r)
         ->patchJson("/api/reservations/{$id}/cancel", ['cancellation_reason' => 'Plans changed.'])
         ->assertOk()
         ->assertJsonPath('data.status', 'cancelled');
});

test('another user cannot cancel someone elses reservation', function () {
    $l     = listing();
    $r     = renter();
    $other = renter();

    $id = reserveFor($r, $l, '2031-01-01', '2031-01-05')->json('data.id');

    $this->actingAs($other)
         ->patchJson("/api/reservations/{$id}/cancel")
         ->assertStatus(403);
});

test('only renter or owner can view a reservation', function () {
    $owner = renter();
    $l     = listing(['owner_id' => $owner->id]);
    $r     = renter();
    $other = renter();

    $id = reserveFor($r, $l, '2031-02-01', '2031-02-05')->json('data.id');

    $this->actingAs($r)->getJson("/api/reservations/{$id}")->assertOk();
    $this->actingAs($owner)->getJson("/api/reservations/{$id}")->assertOk();
    $this->actingAs($other)->getJson("/api/reservations/{$id}")->assertStatus(403);
});

// ── Availability Calendar ─────────────────────────────────────────────────────

test('availability calendar has correct structure', function () {
    $l = listing();

    $this->getJson("/api/rental-listings/{$l->id}/availability?month=2031-03")
         ->assertOk()
         ->assertJsonStructure([
             'data' => ['rental_listing_id', 'total_quantity', 'month',
                 'calendar' => ['*' => ['date', 'available_units', 'reserved_units', 'is_available']]],
         ]);
});

test('calendar reflects reserved units correctly', function () {
    $l = listing(['total_quantity' => 2, 'preparation_days' => 0]);
    $r = renter();

    reserveFor($r, $l, '2031-04-05', '2031-04-08', 1)->assertStatus(201);

    $calendar = $this->getJson("/api/rental-listings/{$l->id}/availability?month=2031-04")
                     ->json('data.calendar');

    $byDate = collect($calendar)->keyBy('date');

    expect($byDate['2031-04-06']['available_units'])->toBe(1);
    expect($byDate['2031-04-15']['available_units'])->toBe(2);
});
