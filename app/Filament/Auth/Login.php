<?php

namespace App\Filament\Auth;

use App\Services\AkunSiswaService;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use SensitiveParameter;

/** Login dengan email, atau NIS/NISN untuk akun siswa. */
class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email / NIS')
            ->placeholder('Siswa cukup ketik NIS')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'email' => AkunSiswaService::emailDariLogin((string) $data['email']),
            'password' => $data['password'],
        ];
    }
}
