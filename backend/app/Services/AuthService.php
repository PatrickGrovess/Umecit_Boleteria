<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private UserRepository $users) {}

    public function register(array $data, Request $request): User
    {
        unset($data['role'], $data['is_active']);
        $user = $this->users->create([...$data, 'role' => 'student', 'is_active' => true]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $user;
    }

    public function login(array $credentials, Request $request): User
    {
        $user = $this->users->findByEmail($credentials['email']);
        if (!$user || !$user->is_active || !Auth::guard('web')->attempt($credentials, false)) {
            throw ValidationException::withMessages(['email' => ['Las credenciales no son válidas o la cuenta está inactiva.']]);
        }

        $request->session()->regenerate();
        return $this->users->refresh($user);
    }

    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
