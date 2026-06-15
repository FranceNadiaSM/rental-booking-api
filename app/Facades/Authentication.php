<?php

namespace App\Facades;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array - register(array $data)
 * @method static array - login(string $email, string $password)
 * @method static void - logout(User $user)
 *
 * @see AuthService
 */
class Authentication extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AuthService::class;
    }
}
