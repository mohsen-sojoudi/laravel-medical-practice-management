
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_profiles', function (Blueprint $table) {
            $table->id();

            $table->string('name', 190);
            $table->string('legal_name', 190)->nullable();

            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();

            $table->string('website', 255)->nullable();

            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->char('country_code', 2)->nullable();

            $table->string('logo_path')->nullable();

            $table->string('timezone', 64)->default('UTC');
            $table->string('default_locale', 5)->default('en');
            $table->char('currency', 3)->default('EUR');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_profiles');
    }
};
