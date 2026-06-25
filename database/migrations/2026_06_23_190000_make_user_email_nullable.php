<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'email')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `users` MODIFY `email` varchar(191) NULL');

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 191)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'email')) {
            return;
        }

        DB::table('users')
            ->whereNull('email')
            ->update([
                'email' => DB::raw("CONCAT('user-', `id`, '@example.local')"),
            ]);

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `users` MODIFY `email` varchar(191) NOT NULL');

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 191)->nullable(false)->change();
        });
    }
};
