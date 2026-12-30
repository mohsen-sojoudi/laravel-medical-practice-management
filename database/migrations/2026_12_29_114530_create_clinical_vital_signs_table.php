<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_vital_signs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('clinical_encounter_id')
                ->constrained('clinical_encounters')
                ->cascadeOnDelete();

            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();

            $table->unsignedSmallInteger('systolic_bp')->nullable();
            $table->unsignedSmallInteger('diastolic_bp')->nullable();

            $table->decimal('oxygen_saturation', 5, 2)->nullable();
            $table->decimal('height_cm', 6, 2)->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->decimal('bmi', 5, 2)->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('recorded_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->dateTime('recorded_at');
            $table->timestamps();

            $table->index(['clinical_encounter_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_vital_signs');
    }
};
