<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}
    public function register(RegisterRequest $request) { $user = $this->auth->register($request->validated(), $request); return ApiResponse::success(['user' => $user], 'Cuenta creada.', 201); }
    public function login(LoginRequest $request) { $user = $this->auth->login($request->validated(), $request); return ApiResponse::success(['user' => $user], 'Sesión iniciada.'); }
    public function logout(Request $request) { $this->auth->logout($request); return ApiResponse::success(null, 'Sesión cerrada.'); }
    public function me(Request $request) { return ApiResponse::success(['user' => $request->user()]); }
}
