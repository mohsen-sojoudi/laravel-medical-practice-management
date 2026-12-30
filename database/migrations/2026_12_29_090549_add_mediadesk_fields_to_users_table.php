<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')
                ->unique()
                ->after('id');

            $table->string('phone', 30)
                ->nullable()
                ->unique()
                ->after('email');

            $table->string('status', 20)
                ->default('active')
                ->after('password');

            $table->timestamp('last_login_at')
                ->nullable()
                ->after('status');

            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropUnique(['phone']);
            $table->dropUnique(['uuid']);

            $table->dropColumn([
                'uuid',
                'phone',
                'status',
                'last_login_at',
            ]);
        });
    }
};
