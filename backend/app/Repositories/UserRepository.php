<?php

namespace App\Repositories;

use App\Models\User;

class UserRepository
{
    public function create(array $data): User { return User::create($data); }
    public function findByEmail(string $email): ?User { return User::where('email', $email)->first(); }
    public function refresh(User $user): User { return $user->refresh(); }
    public function update(User $user, array $data): User { $user->update($data); return $user->refresh(); }
    public function find(int $id): User { return User::findOrFail($id); }
    public function lock(int $id): User { return User::query()->lockForUpdate()->findOrFail($id); }
    public function paginate(int $perPage = 20) { return User::query()->orderBy('name')->paginate($perPage); }
    public function activeAdminCount(bool $lock = false): int { $query = User::where('role', 'admin')->where('is_active', true); if ($lock) $query->lockForUpdate(); return $query->count(); }
}
