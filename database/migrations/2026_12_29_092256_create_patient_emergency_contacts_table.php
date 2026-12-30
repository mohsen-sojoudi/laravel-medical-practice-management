<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_emergency_contacts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();

            $table->string('relationship', 50);
            $table->string('phone', 30);

            $table->string('email', 150)->nullable();
            $table->boolean('is_primary')->default(false);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['patient_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_emergency_contacts');
    }
};
