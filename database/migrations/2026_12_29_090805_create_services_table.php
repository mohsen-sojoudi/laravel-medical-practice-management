
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->string('code', 30)->nullable()->unique();

            $table->text('description')->nullable();

            $table->unsignedSmallInteger('default_duration')
                ->default(20);

            $table->decimal('default_price', 14, 2)
                ->default(0);

            $table->char('currency', 3)->default('EUR');

            $table->string('status', 20)->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
