
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_counters', function (Blueprint $table) {
            $table->id();

            $table->string('key', 50)->unique();
            $table->unsignedBigInteger('current_value')->default(0);
            $table->string('prefix', 20)->nullable();
            $table->unsignedSmallInteger('padding')->default(6);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_counters');
    }
};
