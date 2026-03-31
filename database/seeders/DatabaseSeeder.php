<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $super = Role::query()->where('name', Role::SUPER_ADMIN)->firstOrFail();

        User::query()->updateOrCreate(
            ['email' => env('SEED_SUPER_ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => 'Super Admin',
                'password' => env('SEED_SUPER_ADMIN_PASSWORD', 'ChangeMeNow!123'),
                'role_id' => $super->id,
                'status' => User::STATUS_ACTIVE,
            ]
        );
    }
}
