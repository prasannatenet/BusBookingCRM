<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder as QueryBuilder;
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
        $duplicatePackageAssignments = DB::table('amenity_assignments as package_inclusions')
            ->select('package_inclusions.id')
            ->where('package_inclusions.assignment_type', 'package_inclusion')
            ->whereExists(function (QueryBuilder $query): void {
                $query->selectRaw('1')
                    ->from('amenity_assignments as existing_amenities')
                    ->whereColumn('existing_amenities.amenity_id', 'package_inclusions.amenity_id')
                    ->whereColumn('existing_amenities.amenitable_type', 'package_inclusions.amenitable_type')
                    ->whereColumn('existing_amenities.amenitable_id', 'package_inclusions.amenitable_id')
                    ->where('existing_amenities.assignment_type', 'amenity');
            });

        DB::table('amenity_assignments')
            ->whereIn('id', $duplicatePackageAssignments)
            ->delete();

        DB::table('amenity_assignments')
            ->where('assignment_type', 'package_inclusion')
            ->update(['assignment_type' => 'amenity']);

        Schema::table('amenity_assignments', function (Blueprint $table): void {
            $table->unique(
                ['amenity_id', 'amenitable_type', 'amenitable_id'],
                'amenity_assignment_unique',
            );
        });

        Schema::table('amenity_assignments', function (Blueprint $table): void {
            $table->dropUnique('amenity_assignment_type_unique');
            $table->dropIndex('amenity_assignments_amenity_id_index');
            $table->dropColumn('assignment_type');
        });
    }

    /**
     * Restore the prior schema; consolidated assignments remain in the amenity group.
     */
    public function down(): void
    {
        Schema::table('amenity_assignments', function (Blueprint $table): void {
            $table->index('amenity_id', 'amenity_assignments_amenity_id_index');
            $table->string('assignment_type', 40)->default('amenity');
            $table->unique(
                ['amenitable_type', 'amenitable_id', 'assignment_type', 'amenity_id'],
                'amenity_assignment_type_unique',
            );
            $table->dropUnique('amenity_assignment_unique');
        });
    }
};
