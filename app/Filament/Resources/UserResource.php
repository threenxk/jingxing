<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = '员工用户';

    protected static ?string $modelLabel = '员工用户';

    protected static ?string $pluralModelLabel = '员工用户';

    protected static string | \UnitEnum | null $navigationGroup = '系统管理';

    protected static ?int $navigationSort = 90;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('姓名')
                ->required()
                ->unique(ignoreRecord: true)
                ->mutateStateForValidationUsing(fn (?string $state): string => trim((string) $state))
                ->dehydrateStateUsing(fn (?string $state): string => trim((string) $state))
                ->maxLength(191),

            TextInput::make('email')
                ->label('邮箱')
                ->helperText('选填')
                ->email()
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->maxLength(191),

            TextInput::make('password')
                ->label('密码')
                ->password()
                ->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->minLength(6),

            Toggle::make('is_super_admin')
                ->label('超级管理员')
                ->helperText('可管理员工用户和共享素材权限。')
                ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false),

            Toggle::make('can_manage_shared_assets')
                ->label('允许管理共享素材')
                ->helperText('允许编辑、删除素材以及管理素材文件夹。'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('姓名')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_super_admin')
                    ->label('超管')
                    ->boolean(),

                IconColumn::make('can_manage_shared_assets')
                    ->label('素材管理')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('创建时间')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (User $record): bool => ! $record->is(auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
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
        return static::canAccess() && ! $record->is(auth()->user());
    }
}
