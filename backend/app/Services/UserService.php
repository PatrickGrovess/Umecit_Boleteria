<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserService
{
    public function __construct(private UserRepository $users) {}

    public function update(int $id, array $data): User
    {
        return DB::transaction(function () use ($id, $data) {
            $target = $this->users->lock($id);
            $removesAdmin = $target->isAdmin() && (($data['role'] ?? 'admin') !== 'admin' || ($data['is_active'] ?? true) === false);
            if ($removesAdmin && $this->users->activeAdminCount(lock: true) <= 1) throw new ConflictHttpException('No se puede desactivar al último administrador activo.');
            return $this->users->update($target, $data);
        }, 3);
    }
}
