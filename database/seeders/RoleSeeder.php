<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [Role::SUPER_ADMIN, 'Super Admin'],
            [Role::ADMIN, 'Admin'],
            [Role::SUPPORT_STAFF, 'Support Staff'],
        ];

        foreach ($roles as [$name, $label]) {
            Role::query()->firstOrCreate(
                ['name' => $name],
                ['label' => $label]
            );
        }
    }
}
