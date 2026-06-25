<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shared_asset_folders', function (Blueprint $table) {
            if (! Schema::hasColumn('shared_asset_folders', 'created_by')) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('shared_asset_folders', function (Blueprint $table) {
            if (Schema::hasColumn('shared_asset_folders', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
        });
    }
};
