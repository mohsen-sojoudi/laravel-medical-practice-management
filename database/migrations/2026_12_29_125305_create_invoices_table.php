<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('invoice_number', 50)->unique();

            $table->foreignId('patient_id')
                ->constrained()->restrictOnDelete();

            $table->foreignId('clinical_encounter_id')
                ->nullable()
                ->constrained('clinical_encounters')
                ->restrictOnDelete();

            $table->foreignId('appointment_id')
                ->nullable()
                ->constrained('appointments')
                ->restrictOnDelete();

            $table->string('status', 20)->default('draft');
            // draft, issued, partially_paid, paid, cancelled

            $table->string('currency', 3)->default('IRR');

            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('due_amount', 14, 2)->default(0);

            $table->date('issued_date')->nullable();
            $table->date('due_date')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['patient_id', 'created_at']);
            $table->index(['status', 'issued_date']);
            $table->index('clinical_encounter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
