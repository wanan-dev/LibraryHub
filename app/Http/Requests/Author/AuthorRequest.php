<?php

declare(strict_types=1);

namespace App\Http\Requests\Author;

use Illuminate\Foundation\Http\FormRequest;

class AuthorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-library') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'biography' => ['nullable', 'string'],
            'birth_year' => ['nullable', 'integer', 'min:1', 'max:'.now()->year],
            'country' => ['required', 'string', 'max:255'],
            'pseudonym' => ['nullable', 'string', 'max:255'],
        ];
    }
}
