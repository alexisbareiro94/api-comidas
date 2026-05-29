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
        Schema::table('daily_logs', function (Blueprint $table) {
            $table->integer('calories_consumed')->default(0);
            $table->integer('protein_consumed')->default(0);
            $table->integer('carbs_consumed')->default(0);
            $table->integer('fat_consumed')->default(0);
            $table->integer('calories_burned')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_logs', function (Blueprint $table) {
            $table->dropColumn([
                'calories_consumed',
                'protein_consumed',
                'carbs_consumed',
                'fat_consumed',
                'calories_burned',
            ]);
        });
    }
};
