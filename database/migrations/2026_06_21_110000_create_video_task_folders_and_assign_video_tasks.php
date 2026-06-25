<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_task_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('video_tasks', function (Blueprint $table) {
            $table->foreignId('video_task_folder_id')
                ->nullable()
                ->after('user_id')
                ->constrained('video_task_folders')
                ->restrictOnDelete();
        });

        if (Schema::hasColumn('video_tasks', 'drama_name')) {
            DB::table('video_tasks')
                ->whereNotNull('drama_name')
                ->where('drama_name', '!=', '')
                ->distinct()
                ->pluck('drama_name')
                ->each(function (string $dramaName): void {
                    $name = trim($dramaName);

                    if ($name === '') {
                        return;
                    }

                    $folderId = DB::table('video_task_folders')
                        ->where('name', $name)
                        ->value('id');

                    if (! $folderId) {
                        $folderId = DB::table('video_task_folders')->insertGetId([
                            'name' => $name,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('video_tasks')
                        ->where('drama_name', $dramaName)
                        ->update(['video_task_folder_id' => $folderId]);
                });

            Schema::table('video_tasks', function (Blueprint $table) {
                $table->dropColumn('drama_name');
            });
        }
    }

    public function down(): void
    {
        Schema::table('video_tasks', function (Blueprint $table) {
            $table->string('drama_name')->nullable()->after('title');
        });

        DB::table('video_task_folders')->get(['id', 'name'])->each(function (object $folder): void {
            DB::table('video_tasks')
                ->where('video_task_folder_id', $folder->id)
                ->update(['drama_name' => $folder->name]);
        });

        Schema::table('video_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('video_task_folder_id');
        });

        Schema::dropIfExists('video_task_folders');
    }
};
