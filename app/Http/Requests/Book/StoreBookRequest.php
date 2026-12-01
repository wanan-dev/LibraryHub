<?php

declare(strict_types=1);

namespace App\Http\Requests\Book;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Book::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'isbn' => ['required', 'string', 'max:20', Rule::unique('books')],
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'publication_year' => ['required', 'integer', 'min:1', 'max:'.now()->year],
            'publisher_id' => ['required', 'integer', 'exists:publishers,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'total_copies' => ['required', 'integer', 'min:1'],
            'active' => ['sometimes', 'boolean'],
            'author_ids' => ['required', 'array', 'min:1'],
            'author_ids.*' => ['required', 'integer', 'distinct', 'exists:authors,id'],
        ];
    }
}
