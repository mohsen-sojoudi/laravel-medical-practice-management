<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();

            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->restrictOnDelete();

            $table->string('payment_method', 30);
            // cash, card, bank_transfer, online, other

            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('IRR');

            $table->string('status', 20)->default('completed');
            // pending, completed, failed, refunded

            $table->string('transaction_reference', 150)->nullable();
            $table->text('notes')->nullable();

            $table->dateTime('paid_at')->nullable();

            $table->foreignId('received_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['invoice_id', 'status']);
            $table->index('transaction_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
