<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VideoTaskFolderResource\Pages;
use App\Models\VideoTaskFolder;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VideoTaskFolderResource extends Resource
{
    protected static ?string $model = VideoTaskFolder::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = '剧集文件夹';

    protected static ?string $modelLabel = '剧集文件夹';

    protected static ?string $pluralModelLabel = '剧集文件夹';

    protected static string | \UnitEnum | null $navigationGroup = '视频任务';

    protected static ?int $navigationSort = 11;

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

                TextColumn::make('video_tasks_count')
                    ->label('任务数量')
                    ->counts('videoTasks')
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
                    ->visible(fn (VideoTaskFolder $record): bool => ! $record->videoTasks()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVideoTaskFolders::route('/'),
            'create' => Pages\CreateVideoTaskFolder::route('/create'),
            'edit' => Pages\EditVideoTaskFolder::route('/{record}/edit'),
        ];
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_super_admin;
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
        return static::canAccess();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canAccess()
            && $record instanceof VideoTaskFolder
            && ! $record->videoTasks()->exists();
    }
}
