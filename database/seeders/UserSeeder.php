<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $techRole = Role::where('name', 'Tecnico_N1')->first();

        if (! $adminRole || ! $techRole) {
            $this->command->warn('Roles não encontradas. Execute RoleSeeder primeiro.');
            return;
        }

        User::updateOrCreate(
            ['email' => 'admin@emc.local'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Administrador EMC',
                'password' => Hash::make('password123'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'tecnico1@emc.local'],
            [
                'role_id' => $techRole->id,
                'name' => 'Técnico N1 EMC',
                'password' => Hash::make('password123'),
            ]
        );
    }
}
