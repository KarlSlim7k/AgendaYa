<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Actualiza el unique constraint de business_user_roles para incluir location_id,
 * permitiendo que un usuario tenga el mismo rol en diferentes sucursales del mismo negocio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_user_roles', function (Blueprint $table) {
            $table->dropUnique('idx_business_user_roles_unique');
            $table->unique(
                ['user_id', 'business_id', 'role_id', 'location_id'],
                'idx_business_user_roles_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('business_user_roles', function (Blueprint $table) {
            $table->dropUnique('idx_business_user_roles_unique');
            $table->unique(
                ['user_id', 'business_id', 'role_id'],
                'idx_business_user_roles_unique'
            );
        });
    }
};
