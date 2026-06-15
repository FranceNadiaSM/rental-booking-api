<?php

namespace App\Http\Controllers\Api;

use App\Facades\Authentication;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        ['user' => $user, 'token' => $token] = Authentication::register($data);

        return response()->json(['data' => $user, 'token' => $token], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            ['user' => $user, 'token' => $token] = Authentication::login(
                $request->email,
                $request->password
            );
        } catch (AuthenticationException) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        return response()->json(['data' => $user, 'token' => $token]);
    }

    public function logout(Request $request): JsonResponse
    {
        Authentication::logout($request->user());

        return response()->json(['message' => 'Successfully logged out.']);
    }
}
