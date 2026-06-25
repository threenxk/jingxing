<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('file_path');
            $table->string('original_file_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('duration_seconds');
            $table->string('duration_source', 20);
            $table->timestamp('uploaded_at')->index();
            $table->timestamps();

            $table->index(['user_id', 'uploaded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_tasks');
    }
};
