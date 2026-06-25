<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shared_asset_folder_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('original_file_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('asset_type', 20)->index();
            $table->timestamps();

            $table->index(['shared_asset_folder_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shared_assets');
    }
};
