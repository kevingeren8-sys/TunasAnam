<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {username? : Username untuk admin baru}';

    protected $description = 'Buat akun admin baru (password diketik tersembunyi)';

    public function handle(): int
    {
        $username = mb_strtolower(trim((string) ($this->argument('username') ?? $this->ask('Username'))));
        $password = (string) $this->secret('Password (minimal 8 karakter)');
        $confirmation = (string) $this->secret('Ulangi password');

        $validator = Validator::make(
            ['username' => $username, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'username' => ['required', 'regex:'.User::USERNAME_PATTERN, 'unique:users,username'],
                'password' => ['required', 'confirmed', Password::min(8)],
            ],
            ['username.regex' => User::USERNAME_RULE_MESSAGE],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'username' => $username,
            'role' => Role::Admin,
            'password' => $password,
        ]);

        $this->info("Admin \"{$username}\" berhasil dibuat. Silakan login.");

        return self::SUCCESS;
    }
}
