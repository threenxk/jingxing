<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VideoTaskResource\Pages;
use App\Models\VideoTask;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class VideoTaskResource extends Resource
{
    protected static ?string $model = VideoTask::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-video-camera';

    protected static ?string $navigationLabel = '视频任务';

    protected static ?string $modelLabel = '视频任务';

    protected static ?string $pluralModelLabel = '视频任务';

    protected static string | \UnitEnum | null $navigationGroup = '视频任务';

    protected static ?int $navigationSort = 10;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (auth()->user()?->is_super_admin) {
            return $query;
        }

        return $query->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('标题')
                    ->required()
                    ->maxLength(255),

                Select::make('video_task_folder_id')
                    ->label('剧集文件夹')
                    ->relationship('folder', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->helperText('剧集文件夹由超级管理员统一创建。'),

                TextInput::make('duration_seconds')
                    ->label('视频时长（秒）')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->readOnly()
                    ->helperText('视频时长由系统自动读取，不能手动修改。'),

                FileUpload::make('file_path')
                    ->label('视频文件')
                    ->disk('public')
                    ->directory(fn (Get $get): string => static::uploadDirectory(
                        filled($get('video_task_folder_id')) ? (int) $get('video_task_folder_id') : null,
                    ))
                    ->visibility('public')
                    ->acceptedFileTypes(static::acceptedVideoMimeTypes())
                    ->maxSize((int) config('video.upload_max_kb', 512000))
                    ->storeFileNamesIn('original_file_name')
                    ->downloadable()
                    ->openable()
                    ->required(),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('标题')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('user.name')
                    ->label('上传员工')
                    ->searchable()
                    ->sortable()
                    ->visible(fn (): bool => (bool) auth()->user()?->is_super_admin),

                TextColumn::make('folder.name')
                    ->label('剧集文件夹')
                    ->placeholder('未分类')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('original_file_name')
                    ->label('原文件名')
                    ->placeholder('-')
                    ->limit(40)
                    ->searchable(),

                TextColumn::make('duration_seconds')
                    ->label('时长')
                    ->formatStateUsing(fn (?int $state): string => VideoTask::formatDuration($state))
                    ->summarize(
                        Sum::make()
                            ->label('合计')
                            ->formatStateUsing(fn ($state): string => VideoTask::formatDuration((int) $state)),
                    )
                    ->sortable(),

                TextColumn::make('duration_source')
                    ->label('来源')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'ffprobe' ? '自动' : '手动')
                    ->color(fn (string $state): string => $state === 'ffprobe' ? 'success' : 'warning'),

                TextColumn::make('file_size')
                    ->label('大小')
                    ->formatStateUsing(fn (?int $state): string => static::formatFileSize((int) $state))
                    ->sortable(),

                TextColumn::make('uploaded_at')
                    ->label('上传时间')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                TextColumn::make('file_path')
                    ->label('视频')
                    ->formatStateUsing(fn (): string => '查看')
                    ->url(fn (VideoTask $record): string => Storage::disk('public')->url($record->file_path))
                    ->openUrlInNewTab(),
            ])
            ->filters([
                Filter::make('uploaded_at')
                    ->label('上传日期')
                    ->schema([
                        DatePicker::make('date')
                            ->label('上传日期'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['date'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('uploaded_at', $date))),
            ])
            ->defaultSort('uploaded_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVideoTasks::route('/'),
            'create' => Pages\CreateVideoTask::route('/create'),
            'edit' => Pages\EditVideoTask::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function canCreate(): bool
    {
        return auth()->check();
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof VideoTask
            && ((bool) auth()->user()?->is_super_admin || $record->user_id === auth()->id());
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof VideoTask
            && ((bool) auth()->user()?->is_super_admin || $record->user_id === auth()->id());
    }

    /** @return array<int, string> */
    public static function acceptedVideoMimeTypes(): array
    {
        return [
            'video/mp4',
            'video/quicktime',
            'video/x-msvideo',
            'video/x-matroska',
            'video/webm',
        ];
    }

    public static function uploadDirectory(?int $folderId = null): string
    {
        return sprintf(
            'videos/%d/folders/%s/%s',
            auth()->id(),
            $folderId ?: 'pending',
            now()->format('Y/m/d'),
        );
    }

    public static function formatFileSize(int $bytes): string
    {
        return match (true) {
            $bytes >= 1073741824 => number_format($bytes / 1073741824, 2) . ' GB',
            $bytes >= 1048576 => number_format($bytes / 1048576, 2) . ' MB',
            $bytes >= 1024 => number_format($bytes / 1024, 2) . ' KB',
            default => $bytes . ' B',
        };
    }
}
