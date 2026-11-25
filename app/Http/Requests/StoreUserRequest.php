<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Http\Requests\Concerns\ValidatesUsername;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    use ValidatesUsername;

    protected function prepareForValidation(): void
    {
        $this->normalizeUsername();
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'regex:'.User::USERNAME_PATTERN, 'unique:users,username'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return $this->usernameMessages();
    }
}
