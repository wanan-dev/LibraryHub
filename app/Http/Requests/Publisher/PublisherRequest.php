<?php

declare(strict_types=1);

namespace App\Http\Requests\Publisher;

use App\Models\Publisher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublisherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-library') ?? false;
    }

    public function rules(): array
    {
        $record = $this->route('publisher') ?? $this->route('id');
        $id = $record instanceof Publisher ? $record->getKey() : $record;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('publishers')->ignore($id)],
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
        ];
    }
}
