
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            // Public identifier
            $table->uuid()->unique();

            // Patient identity
            $table->string('medical_record_number', 50)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);

            // Personal information
            $table->date('date_of_birth')->nullable();
            $table->string('sex', 20)->nullable();

            // Contact information
            $table->string('phone', 30)->nullable()->index();
            $table->string('email', 150)->nullable();

            // National identification
            $table->string('national_id', 50)->nullable();
            $table->char('national_id_country_code', 2)->nullable();

            // Address
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->char('country_code', 2)->nullable();

            // General information
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
