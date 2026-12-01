<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-library') ?? false;
    }

    public function rules(): array
    {
        $record = $this->route('user') ?? $this->route('id');
        $id = $record instanceof User ? $record->getKey() : $record;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'role' => ['required', Rule::in(['reader', 'admin'])],
            'active' => ['required', 'boolean'],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
        ];
    }
}
