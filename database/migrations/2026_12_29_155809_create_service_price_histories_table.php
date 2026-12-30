<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_price_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('service_id')
                ->constrained('services')
                ->restrictOnDelete();

            $table->foreignId('doctor_id')
                ->nullable()
                ->constrained('doctors')
                ->nullOnDelete();

            $table->decimal('old_price', 14, 2)->nullable();
            $table->decimal('new_price', 14, 2);

            $table->unsignedSmallInteger('old_duration')->nullable();
            $table->unsignedSmallInteger('new_duration')->nullable();

            $table->char('currency', 3)->default('EUR');

            $table->dateTime('effective_at');

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['service_id', 'effective_at']);
            $table->index(['doctor_id', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_price_histories');
    }
};
