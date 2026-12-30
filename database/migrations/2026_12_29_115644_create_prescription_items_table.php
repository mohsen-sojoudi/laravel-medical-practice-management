<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('prescription_id')
                ->constrained('prescriptions')
                ->restrictOnDelete();

            $table->foreignId('drug_id')
                ->nullable()
                ->constrained('drugs')
                ->nullOnDelete();

            // Historical drug snapshot
            $table->string('generic_name', 255);
            $table->string('brand_name', 255)->nullable();
            $table->string('strength', 100)->nullable();
            $table->string('dosage_form', 100)->nullable();

            // Prescription instructions
            $table->string('dose', 100)->nullable();
            $table->string('dose_unit', 50)->nullable();
            $table->string('route', 100)->nullable();
            $table->string('frequency', 150)->nullable();

            $table->decimal('duration_value', 8, 2)->nullable();
            $table->string('duration_unit', 30)->nullable();

            $table->decimal('quantity', 10, 2)->nullable();
            $table->string('quantity_unit', 50)->nullable();

            $table->unsignedTinyInteger('refills')->default(0);
            $table->text('instructions')->nullable();

            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['prescription_id', 'sort_order']);
            $table->index('drug_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_items');
    }
};
