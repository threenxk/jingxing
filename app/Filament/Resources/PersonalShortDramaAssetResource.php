<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PersonalShortDramaAssetResource\Pages;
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

class PersonalShortDramaAssetResource extends Resource
{
    protected static ?string $model = SharedAsset::class;

    protected static ?string $slug = 'personal-short-drama-assets';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-user-circle';

    protected static string | \UnitEnum | null $navigationGroup = '共享素材';

    protected static ?int $navigationSort = 21;

    public static function getNavigationLabel(): string
    {
        return auth()->user()?->is_super_admin ? '员工个人素材' : '个人短剧素材';
    }

    public static function getModelLabel(): string
    {
        return '个人短剧素材';
    }

    public static function getPluralModelLabel(): string
    {
        return auth()->user()?->is_super_admin ? '员工个人素材' : '个人短剧素材';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('shared_asset_folder_id')
                ->label('素材文件夹')
                ->options(fn (): array => static::personalFolderOptions())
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
                ->acceptedFileTypes(SharedAssetResource::acceptedMimeTypes())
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
                ->formatStateUsing(fn (?int $state): string => SharedAssetResource::formatFileSize((int) $state))
                ->sortable(),

            TextColumn::make('uploader.name')
                ->label('上传人')
                ->sortable()
                ->visible(fn (): bool => (bool) auth()->user()?->is_super_admin),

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
            'index' => Pages\ListPersonalShortDramaAssets::route('/'),
            'create' => Pages\CreatePersonalShortDramaAsset::route('/create'),
            'view' => Pages\ViewPersonalShortDramaAsset::route('/{record}'),
            'edit' => Pages\EditPersonalShortDramaAsset::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['folder.creator', 'uploader'])
            ->personal();

        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->is_super_admin) {
            return $query;
        }

        return $query
            ->where('uploaded_by', $user->id)
            ->whereHas('folder', fn (Builder $query): Builder => $query->ownedBy($user->id));
    }

    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof SharedAsset
            && $record->isPersonalAsset()
            && $record->canBeViewedBy(auth()->user());
    }

    public static function canCreate(): bool
    {
        return auth()->check();
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof SharedAsset
            && $record->isPersonalAsset()
            && $record->canBeManagedBy(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof SharedAsset
            && $record->isPersonalAsset()
            && $record->canBeManagedBy(auth()->user());
    }

    /**
     * @return array<int, string>
     */
    public static function personalFolderOptions(): array
    {
        $query = SharedAssetFolder::query()
            ->personal()
            ->orderBy('name');

        if (! auth()->user()?->is_super_admin) {
            $query->ownedBy((int) auth()->id());
        }

        return $query->pluck('name', 'id')->all();
    }
}
