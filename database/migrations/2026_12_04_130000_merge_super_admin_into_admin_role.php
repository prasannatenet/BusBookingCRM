<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $admin = DB::table('roles')->where('slug', 'admin')->first();
        $legacyAdmin = DB::table('roles')->where('slug', 'super_admin')->first();

        if ($admin === null && $legacyAdmin !== null) {
            DB::table('roles')->where('id', $legacyAdmin->id)->update([
                'name' => 'Admin',
                'slug' => 'admin',
                'is_active' => true,
                'updated_at' => now(),
            ]);

            return;
        }

        if ($admin === null) {
            $adminId = DB::table('roles')->insertGetId([
                'name' => 'Admin',
                'slug' => 'admin',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $adminId = $admin->id;
            DB::table('roles')->where('id', $adminId)->update([
                'name' => 'Admin',
                'is_active' => true,
                'updated_at' => now(),
            ]);
        }

        if ($legacyAdmin !== null) {
            DB::table('users')->where('role_id', $legacyAdmin->id)->update(['role_id' => $adminId]);
            DB::table('roles')->where('id', $legacyAdmin->id)->delete();
        }
    }

    public function down(): void
    {
        $admin = DB::table('roles')->where('slug', 'admin')->first();
        $legacyAdmin = DB::table('roles')->where('slug', 'super_admin')->first();

        if ($admin === null) {
            return;
        }

        if ($legacyAdmin === null) {
            $legacyAdminId = DB::table('roles')->insertGetId([
                'name' => 'Super Admin',
                'slug' => 'super_admin',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $legacyAdminId = $legacyAdmin->id;
        }

        DB::table('users')->where('role_id', $admin->id)->update(['role_id' => $legacyAdminId]);
        DB::table('roles')->where('id', $admin->id)->update([
            'name' => 'Admin',
            'is_active' => false,
            'updated_at' => now(),
        ]);
    }
};
