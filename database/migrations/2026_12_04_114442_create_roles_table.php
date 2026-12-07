<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        $timestamp = now();

        DB::table('roles')->insert([
            ['name' => 'Super Admin', 'slug' => 'super_admin', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['name' => 'Admin', 'slug' => 'admin', 'is_active' => false, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['name' => 'Agent', 'slug' => 'agent', 'is_active' => false, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['name' => 'Driver', 'slug' => 'driver', 'is_active' => false, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['name' => 'Conductor', 'slug' => 'conductor', 'is_active' => false, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['name' => 'Unassigned', 'slug' => 'unassigned', 'is_active' => false, 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ]);

        $unassignedRoleId = DB::table('roles')->where('slug', 'unassigned')->value('id');

        Schema::table('users', function (Blueprint $table) use ($unassignedRoleId): void {
            $table->foreignId('role_id')
                ->default($unassignedRoleId)
                ->constrained('roles')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('role_id');
        });

        Schema::dropIfExists('roles');
    }
};
