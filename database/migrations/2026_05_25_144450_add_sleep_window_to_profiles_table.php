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
            $table->string('sleep_time')->nullable();
            $table->string('wake_time')->nullable();
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->string('hora_dormir')->nullable();
            $table->string('hora_levantarse')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['sleep_time', 'wake_time']);
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn(['hora_dormir', 'hora_levantarse']);
        });
    }
};
