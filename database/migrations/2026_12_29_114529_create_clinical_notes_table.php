<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_notes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('clinical_encounter_id')
                ->unique()
                ->constrained('clinical_encounters')
                ->cascadeOnDelete();

            $table->text('chief_complaint')->nullable();
            $table->longText('history_of_present_illness')->nullable();
            $table->longText('medical_history')->nullable();
            $table->longText('surgical_history')->nullable();
            $table->longText('family_history')->nullable();
            $table->longText('social_history')->nullable();
            $table->longText('current_medications')->nullable();
            $table->longText('allergies')->nullable();
            $table->longText('physical_examination')->nullable();
            $table->longText('assessment')->nullable();
            $table->longText('treatment_plan')->nullable();
            $table->text('follow_up_instructions')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_notes');
    }
};
