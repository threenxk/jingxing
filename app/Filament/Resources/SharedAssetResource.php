<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SharedAssetResource\Pages;
use App\Models\SharedAsset;
use App\Models\SharedAssetFolder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SharedAssetResource extends Resource
{
    protected static ?string $model = SharedAsset::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-folder-open';

    protected static ?string $navigationLabel = '共享素材';

    protected static ?string $modelLabel = '共享素材';

    protected static ?string $pluralModelLabel = '共享素材';

    protected static string | \UnitEnum | null $navigationGroup = '共享素材';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('shared_asset_folder_id')
                ->label('素材文件夹')
                ->options(fn (): array => static::sharedFolderOptions())
                ->searchable()
                ->preload()
                ->live()
                ->required()
                ->validationMessages([
                    'required' => '请选择素材文件夹',
                ]),

            TextInput::make('name')
                ->label('素材名称')
                ->maxLength(255)
                ->helperText('可留空，保存时使用原文件名。'),

            FileUpload::make('file_path')
                ->label('素材文件')
                ->disk('public')
                ->directory(fn (Get $get): string => sprintf(
                    'shared-assets/%s/%s',
                    $get('shared_asset_folder_id') ?: 'pending',
                    now()->format('Y/m'),
                ))
                ->visibility('public')
                ->acceptedFileTypes(static::acceptedMimeTypes())
                ->maxSize((int) config('video.upload_max_kb', 512000))
                ->helperText('单个文件最大 500MB。')
                ->validationMessages([
                    'max' => '素材文件不能超过 500MB。',
                ])
                ->storeFileNamesIn('original_file_name')
                ->downloadable()
                ->openable()
                ->columnSpanFull()
                ->required(),

            Textarea::make('description')
                ->label('说明')
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (SharedAsset $record): string => static::getUrl('view', ['record' => $record]))
            ->columns(static::tableColumns())
            ->filters([
                SelectFilter::make('asset_type')
                    ->label('素材类型')
                    ->options([
                        'document' => '文档',
                        'image' => '图片',
                        'video' => '视频',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions(static::tableActions());
    }

    /**
     * @return array<int, TextColumn>
     */
    public static function tableColumns(): array
    {
        return [
            TextColumn::make('name')
                ->label('素材名称')
                ->searchable()
                ->sortable()
                ->wrap(),

            TextColumn::make('folder.name')
                ->label('文件夹')
                ->badge()
                ->sortable(),

            TextColumn::make('asset_type')
                ->label('类型')
                ->badge()
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    'image' => '图片',
                    'video' => '视频',
                    default => '文档',
                })
                ->color(fn (string $state): string => match ($state) {
                    'image' => 'success',
                    'video' => 'info',
                    default => 'gray',
                }),

            TextColumn::make('original_file_name')
                ->label('文件名')
                ->searchable()
                ->limit(36),

            TextColumn::make('file_size')
                ->label('大小')
                ->formatStateUsing(fn (?int $state): string => static::formatFileSize((int) $state))
                ->sortable(),

            TextColumn::make('uploader.name')
                ->label('上传人')
                ->sortable(),

            TextColumn::make('created_at')
                ->label('上传时间')
                ->dateTime('Y-m-d H:i')
                ->sortable(),
        ];
    }

    /**
     * @return array<int, Action|ViewAction|EditAction|DeleteAction>
     */
    public static function tableActions(): array
    {
        return [
            ViewAction::make(),
            Action::make('download')
                ->label('下载')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (SharedAsset $record): string => route('shared-assets.download', $record)),
            EditAction::make()
                ->visible(fn (SharedAsset $record): bool => static::canEdit($record)),
            DeleteAction::make()
                ->visible(fn (SharedAsset $record): bool => static::canDelete($record)),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSharedAssets::route('/'),
            'create' => Pages\CreateSharedAsset::route('/create'),
            'view' => Pages\ViewSharedAsset::route('/{record}'),
            'edit' => Pages\EditSharedAsset::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['folder.creator', 'uploader'])
            ->shared();
    }

    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof SharedAsset
            && $record->isSharedAsset()
            && $record->canBeViewedBy(auth()->user());
    }

    public static function canCreate(): bool
    {
        return auth()->check();
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof SharedAsset
            && $record->isSharedAsset()
            && $record->canBeManagedBy(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof SharedAsset
            && $record->isSharedAsset()
            && $record->canBeManagedBy(auth()->user());
    }

    /** @return array<int, string> */
    public static function acceptedMimeTypes(): array
    {
        return [
            'text/plain',
            'text/csv',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'video/mp4',
            'video/quicktime',
            'video/x-msvideo',
            'video/x-matroska',
            'video/webm',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function sharedFolderOptions(): array
    {
        return SharedAssetFolder::query()
            ->shared()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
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
