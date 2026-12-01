<?php

declare(strict_types=1);

namespace App\Http\Requests\Book;

use App\Models\Book;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends StoreBookRequest
{
    private function book(): Book
    {
        $book = $this->route('book') ?? $this->route('id');

        return $book instanceof Book ? $book : Book::findOrFail($book);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->book()) ?? false;
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['isbn'] = ['required', 'string', 'max:20', Rule::unique('books')->ignore($this->book()->id)];

        return $rules;
    }
}
