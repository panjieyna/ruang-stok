<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:create', function (): int {
    $validator = Validator::make([
        'name' => $this->ask('Nama'),
        'username' => $this->ask('Username'),
        'email' => $this->ask('Email'),
        'password' => $this->secret('Password (minimal 12 karakter)'),
        'password_confirmation' => $this->secret('Ulangi password'),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', 'unique:users,username'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'confirmed'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    $admin = User::create([...$validator->validated(), 'role' => 'admin']);
    $this->info("Akun admin {$admin->username} berhasil dibuat.");

    return 0;
})->purpose('Membuat akun admin');
