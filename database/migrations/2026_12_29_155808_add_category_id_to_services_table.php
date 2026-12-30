<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add the column only if it does not already exist.
        if (! Schema::hasColumn('services', 'category_id')) {
            Schema::table('services', function (Blueprint $table) {
                $table->unsignedBigInteger('category_id')
                    ->nullable()
                    ->after('id');
            });
        }

        // Add the foreign key only if it does not already exist.
        $foreignKeys = Schema::getForeignKeys('services');

        $hasCategoryForeignKey = collect($foreignKeys)->contains(
            fn (array $foreignKey) => in_array('category_id', $foreignKey['columns'] ?? [], true)
                && ($foreignKey['foreign_table'] ?? null) === 'service_categories'
        );

        if (! $hasCategoryForeignKey) {
            Schema::table('services', function (Blueprint $table) {
                $table->foreign('category_id')
                    ->references('id')
                    ->on('service_categories')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('category_id');
        });
    }
};
