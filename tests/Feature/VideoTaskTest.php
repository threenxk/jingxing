<?php

namespace Tests\Feature;

use App\Filament\Resources\VideoTaskResource;
use App\Filament\Resources\VideoTaskResource\Pages\CreateVideoTask;
use App\Filament\Resources\VideoTaskResource\Pages\EditVideoTask;
use App\Filament\Resources\VideoTaskResource\Pages\ListVideoTasks;
use App\Filament\Resources\VideoTaskFolderResource;
use App\Models\User;
use App\Models\VideoTask;
use App\Models\VideoTaskFolder;
use App\Services\VideoDurationProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VideoTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_user_auth_columns_and_video_tasks_table(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'name',
            'email',
            'email_verified_at',
            'password',
            'remember_token',
        ]));

        $this->assertTrue(Schema::hasColumns('video_tasks', [
            'user_id',
            'video_task_folder_id',
            'title',
            'file_path',
            'original_file_name',
            'mime_type',
            'file_size',
            'duration_seconds',
            'duration_source',
            'uploaded_at',
        ]));
        $this->assertTrue(Schema::hasColumns('video_task_folders', [
            'name',
            'description',
        ]));
        $this->assertFalse(Schema::hasColumn('video_tasks', 'drama_name'));
    }

    public function test_video_task_belongs_to_a_task_folder(): void
    {
        $user = User::factory()->create();
        $folder = VideoTaskFolder::create(['name' => '测试短剧']);

        $task = VideoTask::create([
            'user_id' => $user->id,
            'video_task_folder_id' => $folder->id,
            'title' => 'Episode one',
            'file_path' => 'videos/1/episode-one.mp4',
            'duration_seconds' => 90,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        $this->assertTrue($task->fresh()->folder->is($folder));
        $this->assertSame(1, $folder->videoTasks()->count());
    }

    public function test_only_super_admin_can_manage_task_folders(): void
    {
        $user = User::factory()->create();
        $sharedAssetManager = User::factory()->create(['can_manage_shared_assets' => true]);
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $folder = VideoTaskFolder::create(['name' => '项目一']);

        $this->actingAs($user);
        $this->assertFalse(VideoTaskFolderResource::canAccess());

        $this->actingAs($sharedAssetManager);
        $this->assertFalse(VideoTaskFolderResource::canAccess());

        $this->actingAs($superAdmin);
        $this->assertTrue(VideoTaskFolderResource::canAccess());
        $this->assertTrue(VideoTaskFolderResource::canCreate());
        $this->assertTrue(VideoTaskFolderResource::canEdit($folder));
        $this->assertTrue(VideoTaskFolderResource::canDelete($folder));
    }

    public function test_folder_with_video_tasks_cannot_be_deleted(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $folder = VideoTaskFolder::create(['name' => '项目二']);

        VideoTask::create([
            'user_id' => $superAdmin->id,
            'video_task_folder_id' => $folder->id,
            'title' => 'Episode one',
            'file_path' => 'videos/1/episode-one.mp4',
            'duration_seconds' => 90,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($superAdmin);

        $this->assertFalse(VideoTaskFolderResource::canDelete($folder));
    }

    public function test_upload_directory_contains_selected_task_folder(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->assertStringStartsWith(
            "videos/{$user->id}/folders/42/",
            VideoTaskResource::uploadDirectory(42),
        );
    }

    public function test_title_is_generated_from_original_file_name_without_extension(): void
    {
        $this->assertSame('第一集', VideoTask::titleFromFileName('第一集.mp4'));
        $this->assertSame('第一集 完成版', VideoTask::titleFromFileName(' 第一集 完成版 .mov'));
        $this->assertSame('第一集.v2.完成版', VideoTask::titleFromFileName('第一集.v2.完成版.mp4'));
        $this->assertSame('episode-one', VideoTask::titleFromFileName('uploads/videos/episode-one.webm'));
    }

    public function test_video_task_titles_can_be_duplicated(): void
    {
        $user = User::factory()->create();
        $folder = VideoTaskFolder::create(['name' => '重复标题测试']);

        foreach (['one.mp4', 'two.mp4'] as $fileName) {
            VideoTask::create([
                'user_id' => $user->id,
                'video_task_folder_id' => $folder->id,
                'title' => '相同标题',
                'file_path' => "videos/{$user->id}/{$fileName}",
                'duration_seconds' => 60,
                'duration_source' => 'manual',
                'uploaded_at' => now(),
            ]);
        }

        $this->assertSame(2, VideoTask::where('title', '相同标题')->count());
    }

    public function test_stored_file_path_state_preserves_duration_and_empty_state_clears_it(): void
    {
        $user = User::factory()->create();
        $component = Livewire::actingAs($user)->test(CreateVideoTask::class);
        $itemKey = array_key_first($component->get('data.videos'));
        $durationPath = "data.videos.{$itemKey}.duration_seconds";
        $sourcePath = "data.videos.{$itemKey}.duration_source";
        $filePath = "data.videos.{$itemKey}.file_path";

        $component
            ->set($durationPath, 42)
            ->set($sourcePath, 'ffprobe')
            ->set($filePath, 'videos/1/folders/1/2026/06/22/example.mp4')
            ->assertSet($durationPath, 42)
            ->assertSet($sourcePath, 'ffprobe')
            ->set($filePath, null)
            ->assertSet($durationPath, null)
            ->assertSet($sourcePath, null);
    }

    public function test_video_task_duration_fields_are_read_only(): void
    {
        $user = User::factory()->create();
        $folder = VideoTaskFolder::create(['name' => '只读时长']);
        $task = VideoTask::create([
            'user_id' => $user->id,
            'video_task_folder_id' => $folder->id,
            'title' => 'Read only duration',
            'file_path' => 'videos/1/read-only.mp4',
            'duration_seconds' => 60,
            'duration_source' => 'ffprobe',
            'uploaded_at' => now(),
        ]);

        $createFields = Livewire::actingAs($user)
            ->test(CreateVideoTask::class)
            ->instance()
            ->form
            ->getFlatFields(withHidden: true);
        $createDurationField = collect($createFields)
            ->first(fn ($field, string $key): bool => str_ends_with($key, '.duration_seconds'));

        $this->assertNotNull($createDurationField);
        $this->assertTrue($createDurationField->isReadOnly());

        Livewire::actingAs($user)
            ->test(EditVideoTask::class, ['record' => $task->getRouteKey()])
            ->assertFormFieldReadOnly('duration_seconds');
    }

    public function test_creating_video_task_redirects_to_list_and_uses_probed_duration(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $folder = VideoTaskFolder::create(['name' => '自动时长']);
        $this->mock(VideoDurationProbe::class, function ($mock): void {
            $mock->shouldReceive('durationInSeconds')->andReturn(42);
        });

        Livewire::actingAs($user)
            ->test(CreateVideoTask::class)
            ->fillForm([
                'videos' => [
                    [
                        'video_task_folder_id' => $folder->id,
                        'duration_seconds' => 999,
                        'duration_source' => 'manual',
                        'file_path' => [UploadedFile::fake()->create('episode-one.mp4', 100, 'video/mp4')],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(VideoTaskResource::getUrl('index'));

        $this->assertDatabaseHas('video_tasks', [
            'user_id' => $user->id,
            'video_task_folder_id' => $folder->id,
            'title' => 'episode-one',
            'original_file_name' => 'episode-one.mp4',
            'duration_seconds' => 42,
            'duration_source' => 'ffprobe',
        ]);
    }

    public function test_editing_video_task_cannot_manually_change_duration(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $folder = VideoTaskFolder::create(['name' => '保护时长']);
        $filePath = 'videos/1/protected.mp4';
        Storage::disk('public')->put($filePath, 'video');

        $task = VideoTask::create([
            'user_id' => $user->id,
            'video_task_folder_id' => $folder->id,
            'title' => 'Protected duration',
            'file_path' => $filePath,
            'duration_seconds' => 60,
            'duration_source' => 'ffprobe',
            'uploaded_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(EditVideoTask::class, ['record' => $task->getRouteKey()])
            ->set('data.duration_seconds', 999)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('video_tasks', [
            'id' => $task->id,
            'duration_seconds' => 60,
            'duration_source' => 'ffprobe',
        ]);
    }

    public function test_video_task_resource_is_scoped_to_current_user(): void
    {
        $currentUser = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownTask = VideoTask::create([
            'user_id' => $currentUser->id,
            'title' => 'Own video',
            'file_path' => 'videos/1/own.mp4',
            'duration_seconds' => 60,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        $otherTask = VideoTask::create([
            'user_id' => $otherUser->id,
            'title' => 'Other video',
            'file_path' => 'videos/2/other.mp4',
            'duration_seconds' => 120,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($currentUser);

        $this->assertTrue(VideoTaskResource::getEloquentQuery()->whereKey($ownTask)->exists());
        $this->assertFalse(VideoTaskResource::getEloquentQuery()->whereKey($otherTask)->exists());
        $this->assertTrue(VideoTaskResource::canEdit($ownTask));
        $this->assertFalse(VideoTaskResource::canEdit($otherTask));
        $this->assertTrue(VideoTaskResource::canDelete($ownTask));
        $this->assertFalse(VideoTaskResource::canDelete($otherTask));
    }

    public function test_super_admin_can_view_edit_and_delete_all_video_tasks(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $otherUser = User::factory()->create();

        $superAdminTask = VideoTask::create([
            'user_id' => $superAdmin->id,
            'title' => 'Admin video',
            'file_path' => 'videos/1/admin.mp4',
            'duration_seconds' => 60,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        $otherTask = VideoTask::create([
            'user_id' => $otherUser->id,
            'title' => 'Other video',
            'file_path' => 'videos/2/other.mp4',
            'duration_seconds' => 120,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($superAdmin);

        $this->assertTrue(VideoTaskResource::getEloquentQuery()->whereKey($superAdminTask)->exists());
        $this->assertTrue(VideoTaskResource::getEloquentQuery()->whereKey($otherTask)->exists());
        $this->assertTrue(VideoTaskResource::canEdit($superAdminTask));
        $this->assertTrue(VideoTaskResource::canEdit($otherTask));
        $this->assertTrue(VideoTaskResource::canDelete($superAdminTask));
        $this->assertTrue(VideoTaskResource::canDelete($otherTask));
    }

    public function test_super_admin_video_task_list_uses_employee_tabs_and_only_date_filter(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $employee = User::factory()->create(['name' => 'Employee One']);

        VideoTask::create([
            'user_id' => $superAdmin->id,
            'title' => 'Admin video',
            'file_path' => 'videos/1/admin.mp4',
            'duration_seconds' => 60,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        VideoTask::create([
            'user_id' => $employee->id,
            'title' => 'Employee video',
            'file_path' => 'videos/2/employee.mp4',
            'duration_seconds' => 120,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        VideoTask::create([
            'user_id' => $employee->id,
            'title' => 'Employee yesterday video',
            'file_path' => 'videos/2/employee-yesterday.mp4',
            'duration_seconds' => 180,
            'duration_source' => 'manual',
            'uploaded_at' => now()->subDay(),
        ]);

        $component = Livewire::actingAs($superAdmin)->test(ListVideoTasks::class);
        $instance = $component->instance();
        $tabs = $instance->getTabs();
        $todayTaskCount = VideoTask::query()->whereDate('uploaded_at', today())->count();

        $component->assertSet('activeTab', 'all');
        $this->assertArrayHasKey('all', $tabs);
        $this->assertArrayHasKey('user-' . $superAdmin->id, $tabs);
        $this->assertArrayHasKey('user-' . $employee->id, $tabs);
        $this->assertSame((string) $todayTaskCount, $tabs['all']->getBadge());
        $this->assertSame('1', $tabs['user-' . $employee->id]->getBadge());
        $this->assertSame(2, $tabs['user-' . $employee->id]->modifyQuery(VideoTaskResource::getEloquentQuery())->count());
        $this->assertSame(['uploaded_at'], array_keys($instance->getTable()->getFilters()));
    }

    public function test_regular_user_video_task_list_does_not_show_employee_tabs(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test(ListVideoTasks::class);

        $this->assertSame([], $component->instance()->getTabs());
    }

    public function test_today_statistics_only_include_current_user_and_today(): void
    {
        $currentUser = User::factory()->create();
        $otherUser = User::factory()->create();

        VideoTask::create([
            'user_id' => $currentUser->id,
            'title' => 'Today one',
            'file_path' => 'videos/1/today-one.mp4',
            'duration_seconds' => 60,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        VideoTask::create([
            'user_id' => $currentUser->id,
            'title' => 'Today two',
            'file_path' => 'videos/1/today-two.mp4',
            'duration_seconds' => 120,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        VideoTask::create([
            'user_id' => $currentUser->id,
            'title' => 'Yesterday',
            'file_path' => 'videos/1/yesterday.mp4',
            'duration_seconds' => 300,
            'duration_source' => 'manual',
            'uploaded_at' => now()->subDay(),
        ]);

        VideoTask::create([
            'user_id' => $otherUser->id,
            'title' => 'Other today',
            'file_path' => 'videos/2/other-today.mp4',
            'duration_seconds' => 600,
            'duration_source' => 'manual',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($currentUser);

        $todayQuery = VideoTask::query()
            ->where('user_id', auth()->id())
            ->whereDate('uploaded_at', today());

        $this->assertSame(2, $todayQuery->count());
        $this->assertSame(180, (int) $todayQuery->sum('duration_seconds'));
        $this->assertSame('03:00', VideoTask::formatDuration(180));
    }

    public function test_duration_probe_returns_null_when_ffprobe_is_unavailable(): void
    {
        config(['video.ffprobe_binary' => 'definitely-missing-ffprobe-binary']);

        $path = tempnam(sys_get_temp_dir(), 'video-task-test-');
        file_put_contents($path, 'not a real video');

        try {
            $this->assertNull(app(VideoDurationProbe::class)->durationInSeconds($path));
        } finally {
            @unlink($path);
        }
    }
}
