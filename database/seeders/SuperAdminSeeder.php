<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) config('services.super_admin.name'));
        $email = strtolower(trim((string) config('services.super_admin.email')));
        $password = (string) config('services.super_admin.password');

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$password || strlen($password) < 16) {
            throw new RuntimeException(
                'Set SUPER_ADMIN_NAME, SUPER_ADMIN_EMAIL, and a SUPER_ADMIN_PASSWORD of at least 16 characters before running this seeder.'
            );
        }

        $user = User::query()->where('email', $email)->first();
        if ($user && !$user->isSuperAdmin()) {
            throw new RuntimeException('The configured Super Admin email already belongs to a non-Super Admin account.');
        }

        $this->call(AdminAccessSeeder::class);

        $user ??= new User();
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'super_admin',
            'is_admin' => true,
            'status' => 'active',
        ])->save();
        $user->syncRoles(['Super Admin']);
    }
}
