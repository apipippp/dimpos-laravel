<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9_.]{3,30}$/', 'unique:users,username'],
            'role' => ['required', 'in:admin,kasir'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ];
    }
}
