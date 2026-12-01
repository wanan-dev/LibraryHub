<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-library') ?? false;
    }

    public function rules(): array
    {
        $record = $this->route('category') ?? $this->route('id');
        $id = $record instanceof Category ? $record->getKey() : $record;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($id)],
            'slug' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($id)],
            'description' => ['nullable', 'string'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
