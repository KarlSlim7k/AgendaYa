<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_user_roles', function (Blueprint $table) {
            $table->foreignId('location_id')
                ->nullable()
                ->after('role_id')
                ->constrained('business_locations')
                ->onDelete('set null');

            $table->index('location_id');
        });
    }

    public function down(): void
    {
        Schema::table('business_user_roles', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropIndex(['location_id']);
            $table->dropColumn('location_id');
        });
    }
};