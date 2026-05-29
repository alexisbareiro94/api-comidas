<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('fats_target')->nullable();
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->integer('grasas_objetivo_g')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('fats_target');
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn('grasas_objetivo_g');
        });
    }
};
