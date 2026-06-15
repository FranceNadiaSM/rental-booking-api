<?php

namespace App\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * BaseApiController
 *
 * Provides a generic CRUD implementation that child controllers inherit.
 * Each controller declares which Model, validation rules and (optionally)
 * which relations to eager-load — the base handles the rest.
 *
 * Override any method in the child controller to customise behaviour
 * without touching the base class.
 *
 * ┌─────────────────────────────────────────────────────────────┐
 * │  Required in child:   protected string $model = Foo::class  │
 * │  Optional overrides:  rules(), storeRules(), updateRules()  │
 * │                       relations(), itemRelations()          │
 * │                       afterStore(), afterUpdate()           │
 * └─────────────────────────────────────────────────────────────┘
 */
abstract class BaseApiController extends Controller
{
    // ── Required: set in each child controller ────────────────────────────────

    /** @var class-string<Model> The Eloquent model this controller manages. */
    protected string $model;

    // ── Optional overrides ────────────────────────────────────────────────────

    /**
     * Shared validation rules used by both store and update.
     * Child controllers should override storeRules() / updateRules() instead
     * when the two sets differ.
     */
    protected function rules(): array
    {
        return [];
    }

    /** Rules exclusive to store (POST). Merged on top of rules(). */
    protected function storeRules(): array
    {
        return [];
    }

    /** Rules exclusive to update (PUT/PATCH). Merged on top of rules(). */
    protected function updateRules(): array
    {
        return [];
    }

    /** Relations to eager-load on index(). */
    protected function relations(): array
    {
        return [];
    }

    /** Relations to eager-load on show() and after store/update. */
    protected function itemRelations(): array
    {
        return $this->relations();
    }

    /** Items per page for index(). */
    protected int $perPage = 15;

    // ── Hooks (no-op by default; override in child to add logic) ─────────────

    /** Called with the newly created model instance after store(). */
    protected function afterStore(Model $model, Request $request): void {}

    /** Called with the updated model instance after update(). */
    protected function afterUpdate(Model $model, Request $request): void {}

    // ── Response helpers ──────────────────────────────────────────────────────

    protected function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    protected function message(string $message, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }

    // ── CRUD actions ──────────────────────────────────────────────────────────

    /**
     * GET /resource
     * Paginated listing. Child can override to add scopes/filters.
     */
    public function index(Request $request): JsonResponse
    {
        $items = $this->model::query()
            ->with($this->relations())
            ->paginate($this->perPage);

        return $this->ok($items);
    }

    /**
     * POST /resource
     */
    public function store(Request $request): JsonResponse
    {
        $data  = $request->validate(array_merge($this->rules(), $this->storeRules()));
        $model = $this->model::create($data);

        if ($this->itemRelations()) {
            $model->load($this->itemRelations());
        }

        $this->afterStore($model, $request);

        return $this->ok($model, 201);
    }

    /**
     * GET /resource/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $model = $this->model::with($this->itemRelations())->findOrFail($id);

        return $this->ok($model);
    }

    /**
     * PUT/PATCH /resource/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $model = $this->model::findOrFail($id);
        $data  = $request->validate(array_merge($this->rules(), $this->updateRules()));

        $model->update($data);

        if ($this->itemRelations()) {
            $model->load($this->itemRelations());
        }

        $this->afterUpdate($model, $request);

        return $this->ok($model->fresh());
    }

    /**
     * DELETE /resource/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $model = $this->model::findOrFail($id);
        $model->delete();

        return $this->message('Resource deleted successfully.');
    }
}
