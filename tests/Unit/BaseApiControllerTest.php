<?php

use App\Http\Controllers\Api\BaseApiController;
use App\Models\RentalListing;
use App\Models\User;
use Illuminate\Http\Request;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

/**
 * Concrete anonymous child of BaseApiController for testing
 * the generic CRUD methods in isolation.
 */
function makeConcreteController(string $model, array $rules = [], array $relations = []): BaseApiController
{
    return new class ($model, $rules, $relations) extends BaseApiController {
        public function __construct(
            string $m, private array $r, private array $rel
        ) {
            $this->model = $m;
        }
        protected function rules(): array      { return $this->r; }
        protected function relations(): array  { return $this->rel; }
    };
}

// ── Generic index ─────────────────────────────────────────────────────────────

test('BaseApiController index returns paginated results', function () {
    RentalListing::factory()->count(3)->create();

    $controller = makeConcreteController(RentalListing::class);
    $response   = $controller->index(new Request());

    $data = $response->getData(true);

    expect($data['data']['data'])->toHaveCount(3);
});

// ── Generic show ──────────────────────────────────────────────────────────────

test('BaseApiController show returns correct model', function () {
    $listing = RentalListing::factory()->create(['name' => 'Find Me']);

    $controller = makeConcreteController(RentalListing::class);
    $response   = $controller->show(new Request(), $listing->id);
    $data       = $response->getData(true);

    expect($data['data']['name'])->toBe('Find Me');
});

test('BaseApiController show returns 404 for missing model', function () {
    $controller = makeConcreteController(RentalListing::class);

    expect(fn () => $controller->show(new Request(), 9999))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
});

// ── Generic destroy ───────────────────────────────────────────────────────────

test('BaseApiController destroy soft-deletes the model', function () {
    $listing = RentalListing::factory()->create();

    $controller = makeConcreteController(RentalListing::class);
    $response   = $controller->destroy(new Request(), $listing->id);

    expect($response->getData(true)['message'])->toContain('deleted');
    $this->assertSoftDeleted('rental_listings', ['id' => $listing->id]);
});

// ── afterStore / afterUpdate hooks ────────────────────────────────────────────

test('afterStore hook is called after store', function () {
    $hookCalled = false;

    $controller = new class (RentalListing::class, $hookCalled) extends BaseApiController {
        public function __construct(string $m, public bool &$hookCalled)
        {
            $this->model = $m;
        }
        protected function rules(): array { return [
            'owner_id' => 'required', 'name' => 'required',
            'description' => 'required', 'price_per_day' => 'required',
        ]; }
        protected function afterStore(\Illuminate\Database\Eloquent\Model $model, Request $request): void
        {
            $this->hookCalled = true;
        }
    };

    $owner   = User::factory()->create();
    $request = Request::create('/test', 'POST', [
        'owner_id' => $owner->id, 'name' => 'Hook Test',
        'description' => 'desc', 'price_per_day' => 10,
    ]);

    $controller->store($request);

    expect($hookCalled)->toBeTrue();
});

// ── ok() / message() helpers ──────────────────────────────────────────────────

test('ok() wraps data with correct status', function () {
    $controller = makeConcreteController(RentalListing::class);
    $response   = $controller->ok(['foo' => 'bar'], 201);

    expect($response->getStatusCode())->toBe(201);
    expect($response->getData(true))->toMatchArray(['data' => ['foo' => 'bar']]);
});

test('message() returns json message with correct status', function () {
    $controller = makeConcreteController(RentalListing::class);
    $response   = $controller->message('Done.', 200);

    expect($response->getData(true)['message'])->toBe('Done.');
});
