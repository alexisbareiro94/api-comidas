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
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_cm', 5, 2)->nullable();
            $table->integer('age')->nullable();
            $table->string('target')->nullable(); // fat_loss, maintenance, muscle_gain
            $table->integer('daily_calorie_target')->nullable();
            $table->integer('protein_target')->nullable();
            $table->integer('carbs_target')->nullable();
            $table->json('training_days')->nullable();
            $table->string('preferred_training_time')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'weight_kg',
                'height_cm',
                'age',
                'target',
                'daily_calorie_target',
                'protein_target',
                'carbs_target',
                'training_days',
                'preferred_training_time',
            ]);
        });
    }
};
