<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $superAdmin = User::withTrashed()
            ->whereIn('email', ['superadmin@literasitamsel.id', 'superadmin@example.com'])
            ->first();

        $superAdminData = [
            'name'       => 'Super Admin',
            'username'   => 'superadmin',
            'email'      => 'superadmin@example.com',
            'password'   => Hash::make('password123'),
            'role'       => 'super-admin',
            'status'     => 'aktif',
            'privileges' => [
                'publikasi'        => true,
                'digital_library'  => true,
                'join_us'          => true,
                'media_partners'   => true,
                'identitas_konten' => true,
            ],
        ];

        if ($superAdmin) {
            if ($superAdmin->trashed()) {
                $superAdmin->restore();
            }

            $superAdmin->update($superAdminData);
        } else {
            User::create($superAdminData);
        }

        User::updateOrCreate(
            ['email' => 'admin@literasitamsel.id'],
            [
                'name'       => 'Admin Konten & Pustaka',
                'username'   => 'adminkonten',
                'password'   => Hash::make('password123'),
                'role'       => 'admin',
                'status'     => 'aktif',
                'privileges' => [
                    'publikasi'        => true,
                    'digital_library'  => true,
                    'join_us'          => false,
                    'media_partners'   => false,
                    'identitas_konten' => false,
                ],
            ]
        );
    }
}
