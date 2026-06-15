<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends BaseApiController
{
    protected string $model = User::class;

    /**
     * GET /user/profile — return the authenticated user's own profile.
     * Overrides the generic show() to always resolve from the token.
     */
    public function profile(Request $request): JsonResponse
    {
        return $this->ok($request->user());
    }
}
