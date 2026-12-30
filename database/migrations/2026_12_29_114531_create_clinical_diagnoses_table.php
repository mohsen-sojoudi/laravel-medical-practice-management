<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_diagnoses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('clinical_encounter_id')
                ->constrained('clinical_encounters')
                ->cascadeOnDelete();

            $table->string('code', 30)->nullable();
            $table->string('code_system', 30)->nullable();
            // ICD-10, ICD-11, SNOMED-CT, ...

            $table->string('description', 500);
            $table->string('diagnosis_type', 20)->default('primary');
            // primary, secondary

            $table->boolean('is_confirmed')->default(false);
            $table->text('notes')->nullable();

            $table->foreignId('recorded_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['clinical_encounter_id', 'diagnosis_type']);
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_diagnoses');
    }
};
