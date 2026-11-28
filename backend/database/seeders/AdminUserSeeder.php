<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if (!$email || !$password || strlen($password) < 24) {
            if (app()->environment('local')) throw new RuntimeException('Define ADMIN_EMAIL y ADMIN_PASSWORD (mínimo 24 caracteres) antes de sembrar.');
            return;
        }
        User::firstOrCreate(['email' => $email], ['name' => 'Administración UMECIT Experience', 'password' => $password, 'role' => 'admin', 'is_active' => true]);
    }
}
