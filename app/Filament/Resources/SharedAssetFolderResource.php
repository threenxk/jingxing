<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SharedAssetFolderResource\Pages;
use App\Models\SharedAssetFolder;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SharedAssetFolderResource extends Resource
{
    protected static ?string $model = SharedAssetFolder::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = '素材文件夹';

    protected static ?string $modelLabel = '素材文件夹';

    protected static ?string $pluralModelLabel = '素材文件夹';

    protected static string | \UnitEnum | null $navigationGroup = '共享素材';

    protected static ?int $navigationSort = 22;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('creator');

        if (auth()->user()?->is_super_admin) {
            return $query;
        }

        return $query->where('created_by', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('文件夹名称')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(191),

            Textarea::make('description')
                ->label('说明')
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('文件夹名称')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('说明')
                    ->limit(50)
                    ->placeholder('-'),

                TextColumn::make('creator.name')
                    ->label('创建账号')
                    ->placeholder('遗留共享文件夹')
                    ->searchable()
                    ->sortable()
                    ->visible(fn (): bool => (bool) auth()->user()?->is_super_admin),

                TextColumn::make('assets_count')
                    ->label('素材数量')
                    ->counts('assets')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('创建时间')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (SharedAssetFolder $record): void {
                        static::deleteAssetsBeforeDeleting($record);
                    })
                    ->visible(fn (SharedAssetFolder $record): bool => static::canDelete($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSharedAssetFolders::route('/'),
            'create' => Pages\CreateSharedAssetFolder::route('/create'),
            'edit' => Pages\EditSharedAssetFolder::route('/{record}/edit'),
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return static::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof SharedAssetFolder
            && static::canAccess()
            && ((bool) auth()->user()?->is_super_admin || $record->created_by === auth()->id());
    }

    public static function canDelete(Model $record): bool
    {
        if (! static::canAccess() || ! $record instanceof SharedAssetFolder) {
            return false;
        }

        if ((bool) auth()->user()?->is_super_admin) {
            return true;
        }

        return $record->created_by === auth()->id()
            && ! $record->assets()->exists();
    }

    public static function deleteAssetsBeforeDeleting(SharedAssetFolder $record): void
    {
        if (! auth()->user()?->is_super_admin) {
            return;
        }

        $record->assets()->get()->each->delete();
    }
}
