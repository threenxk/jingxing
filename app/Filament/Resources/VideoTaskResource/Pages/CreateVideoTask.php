<?php

namespace App\Filament\Resources\VideoTaskResource\Pages;

use App\Filament\Resources\VideoTaskResource;
use App\Models\VideoTask;
use App\Services\VideoDurationProbe;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CreateVideoTask extends CreateRecord
{
    protected static string $resource = VideoTaskResource::class;

    protected static bool $canCreateAnother = false;

    protected Width | string | null $maxContentWidth = Width::Full;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Repeater::make('videos')
                    ->extraAttributes(['class' => 'video-task-auto-grid'])
                    ->columnSpanFull()
                    ->label('视频')
                    ->schema([
                        Select::make('video_task_folder_id')
                            ->label('剧集文件夹')
                            ->relationship('folder', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->validationMessages([
                                'required' => '请选择文件夹',
                            ])
                            ->helperText('剧集文件夹由超级管理员统一创建。'),

                        TextInput::make('duration_seconds')
                            ->label('视频时长（秒）')
                            ->numeric()
                            ->minValue(1)
                            ->readOnly()
                            ->helperText('上传完成后会自动填入；无法自动读取时不能保存。'),

                        FileUpload::make('file_path')
                            ->label('视频文件')
                            ->disk('public')
                            ->directory(fn (Get $get): string => VideoTaskResource::uploadDirectory(
                                filled($get('video_task_folder_id')) ? (int) $get('video_task_folder_id') : null,
                            ))
                            ->visibility('public')
                            ->acceptedFileTypes(VideoTaskResource::acceptedVideoMimeTypes())
                            ->maxSize((int) config('video.upload_max_kb', 512000))
                            ->storeFileNamesIn('original_file_name')
                            ->downloadable()
                            ->openable()
                            ->afterStateUpdated(function (Set $set, mixed $state): void {
                                if (blank($state)) {
                                    $set('duration_seconds', null);
                                    $set('duration_source', null);

                                    return;
                                }

                                if (! $state instanceof TemporaryUploadedFile) {
                                    return;
                                }

                                $duration = app(VideoDurationProbe::class)->durationInSeconds($state->getRealPath());

                                if (! $duration) {
                                    $set('duration_seconds', null);
                                    $set('duration_source', null);

                                    return;
                                }

                                $set('duration_seconds', $duration);
                                $set('duration_source', 'ffprobe');
                            })
                            ->required(),

                        Hidden::make('duration_source'),
                    ])
                    ->defaultItems(1)
                    ->minItems(1)
                    ->addActionLabel('再添加一个视频')
                    ->grid(1)
                    ->columns(1),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $records = collect($data['videos'] ?? [])
            ->map(fn (array $video): VideoTask => $this->createVideoTask($video));

        return $records->firstOrFail();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    /**
     * @param  array<string, mixed>  $video
     */
    private function createVideoTask(array $video): VideoTask
    {
        $filePath = (string) ($video['file_path'] ?? '');
        $disk = Storage::disk('public');
        $absolutePath = $disk->path($filePath);
        $originalFileName = (string) ($video['original_file_name'] ?? basename($filePath));

        $durationSeconds = app(VideoDurationProbe::class)->durationInSeconds($absolutePath);

        if (! $durationSeconds || $durationSeconds < 1) {
            throw ValidationException::withMessages([
                'data.videos' => '无法自动读取视频时长，请检查 ffprobe 是否可用或更换视频文件。',
            ]);
        }

        return VideoTask::create([
            'user_id' => auth()->id(),
            'video_task_folder_id' => (int) $video['video_task_folder_id'],
            'title' => VideoTask::titleFromFileName($originalFileName),
            'file_path' => $filePath,
            'original_file_name' => $originalFileName,
            'mime_type' => $disk->mimeType($filePath),
            'file_size' => $disk->size($filePath),
            'duration_seconds' => $durationSeconds,
            'duration_source' => 'ffprobe',
            'uploaded_at' => now(),
        ]);
    }
}
