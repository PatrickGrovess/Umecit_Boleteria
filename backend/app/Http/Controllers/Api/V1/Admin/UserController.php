<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\UserRepository;
use App\Services\UserService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private UserRepository $users, private UserService $service) {}
    public function index() { $rows = $this->users->paginate(); return ApiResponse::success(['items' => $rows->items(), 'pagination' => ['page' => $rows->currentPage(), 'pages' => $rows->lastPage(), 'total' => $rows->total()]]); }
    public function update(Request $request, int $user)
    {
        $data = $request->validate(['role' => ['sometimes', 'in:admin,student'], 'is_active' => ['sometimes', 'boolean']]);
        return ApiResponse::success($this->service->update($user, $data), 'Usuario actualizado.');
    }
}
