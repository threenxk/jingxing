<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('name')
            ->label('姓名')
            ->required()
            ->maxLength(191)
            ->autocomplete('username')
            ->autofocus()
            ->mutateStateForValidationUsing(fn (?string $state): string => trim((string) $state))
            ->dehydrateStateUsing(fn (?string $state): string => trim((string) $state));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.name' => '姓名或密码错误。',
        ]);
    }
}
