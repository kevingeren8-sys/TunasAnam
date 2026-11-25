<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Http\Requests\Concerns\ValidatesUsername;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    use ValidatesUsername;

    protected function prepareForValidation(): void
    {
        $this->normalizeUsername();
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'username' => ['required', 'string', 'regex:'.User::USERNAME_PATTERN, Rule::unique('users', 'username')->ignore($user)],
            'role' => [
                'required',
                Rule::enum(Role::class),
                // An admin cannot demote themselves and lock everyone out of admin pages.
                Rule::when($user->is($this->user()), [Rule::in([Role::Admin->value])]),
            ],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->usernameMessages(),
            'role.in' => 'Kamu tidak bisa mengubah role akunmu sendiri.',
        ];
    }
}
