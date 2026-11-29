<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan cache permission Spatie
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Daftar role HCI
        $roles = [
            'owner',
            'hrd_pusat',
            'hrd_area',
            'finance_pusat',
            'admin_pusat',
            'admin_assistant_area',
            'finance_area',
            'admin_cabang',
            'admin_editing',
            'admin_printing',
            'support',
        ];

        // Buat role jika belum tersedia
        foreach ($roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        // Buat akun Owner jika belum tersedia
        $owner = User::firstOrCreate(
            ['email' => 'owner@hci.local'],
            [
                'name' => 'Owner HCI',
                'password' => '12345678',
            ]
        );

        // Pastikan Owner memiliki role owner
        if (! $owner->hasRole('owner')) {
            $owner->assignRole('owner');
        }

        // Bersihkan cache kembali
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}