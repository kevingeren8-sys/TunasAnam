<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;

trait ValidatesUsername
{
    protected function normalizeUsername(): void
    {
        $this->merge(['username' => mb_strtolower(trim((string) $this->input('username')))]);
    }

    /** @return array<string, string> */
    protected function usernameMessages(): array
    {
        return [
            'username.regex' => User::USERNAME_RULE_MESSAGE,
        ];
    }
}
