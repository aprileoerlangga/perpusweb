<?php

namespace Database\Seeders;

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
        // Membuat Admin default
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('12345678'),
            'email_verified_at' => now(),
        ]);

        // Assign role admin
        $admin->assignRole('admin');

        // Membuat Member default untuk testing
        $member = User::create([
            'name' => 'Member',
            'email' => 'member@gmail.com',
            'password' => Hash::make('12345678'),
            'email_verified_at' => now(),
        ]);

        // Assign role member
        $member->assignRole('member');

        // Membuat Librarian default untuk testing
        $librarian = User::create([
            'name' => 'Pustakawan',
            'email' => 'librarian@perpusweb.com',
            'password' => Hash::make('librarian123'),
            'email_verified_at' => now(),
        ]);

        // Assign role librarian
        $librarian->assignRole('librarian');

        // Membuat beberapa member dummy untuk testing
        $dummyMembers = [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Siti Nurhaliza',
                'email' => 'siti@example.com',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Ahmad Fauzi',
                'email' => 'ahmad@example.com',
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($dummyMembers as $memberData) {
            $memberData['email_verified_at'] = now();
            $newMember = User::create($memberData);
            $newMember->assignRole('member');
        }
    }
}
