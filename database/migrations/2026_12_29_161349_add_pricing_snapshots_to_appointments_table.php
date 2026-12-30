
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('service_name_snapshot', 150)
                ->nullable();

            $table->string('service_code_snapshot', 30)
                ->nullable();

            $table->decimal('service_price', 14, 2)
                ->nullable();

            $table->unsignedSmallInteger('service_duration')
                ->nullable();

            $table->char('currency', 3)
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn([
                'service_name_snapshot',
                'service_code_snapshot',
                'service_price',
                'service_duration',
                'currency',
            ]);
        });
    }
};
