<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Membuat permissions untuk sistem perpustakaan
        $permissions = [
            // Permissions untuk kategori buku
            'view-categories',
            'create-category',
            'edit-category',
            'delete-category',

            // Permissions untuk buku
            'view-books',
            'create-book',
            'edit-book',
            'delete-book',
            'import-books',
            'export-books',

            // Permissions untuk member/user management
            'view-members',
            'create-member',
            'edit-member',
            'delete-member',
            'manage-member-roles',

            // Permissions untuk peminjaman
            'view-loans',
            'create-loan',
            'edit-loan',
            'delete-loan',
            'approve-loan',
            'return-book',
            'extend-loan',
            'view-loan-history',

            // Permissions untuk dashboard dan laporan
            'view-admin-dashboard',
            'view-member-dashboard',
            'view-reports',
            'export-reports',

            // Permissions untuk sistem
            'manage-settings',
            'view-logs',
        ];

        // Membuat permissions
        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Membuat role Admin
        $adminRole = Role::create(['name' => 'admin']);

        // Memberikan semua permissions ke admin
        $adminRole->givePermissionTo(Permission::all());

        // Membuat role Member
        $memberRole = Role::create(['name' => 'member']);

        // Memberikan permissions terbatas ke member
        $memberPermissions = [
            'view-books',
            'view-member-dashboard',
            'create-loan',
            'view-loans',
            'view-loan-history',
            'return-book',
        ];

        $memberRole->givePermissionTo($memberPermissions);

        // Optional: Membuat role Librarian (pustakawan) - antara admin dan member
        $librarianRole = Role::create(['name' => 'librarian']);

        $librarianPermissions = [
            'view-categories',
            'create-category',
            'edit-category',
            'view-books',
            'create-book',
            'edit-book',
            'import-books',
            'export-books',
            'view-members',
            'view-loans',
            'create-loan',
            'edit-loan',
            'approve-loan',
            'return-book',
            'extend-loan',
            'view-loan-history',
            'view-admin-dashboard',
            'view-reports',
            'export-reports',
        ];

        $librarianRole->givePermissionTo($librarianPermissions);
    }
}
