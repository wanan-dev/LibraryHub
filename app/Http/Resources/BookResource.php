<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'isbn' => $this->isbn,
            'title' => $this->title,
            'publication_year' => $this->publication_year,
            'owner_id' => $this->user_id,
            'total_copies' => $this->total_copies,
            'available_copies' => $this->available_copies,
            'active' => $this->active,
            'publisher' => $this->whenLoaded('publisher', fn () => ['id' => $this->publisher->id, 'name' => $this->publisher->name]),
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'authors' => $this->whenLoaded('authors', fn () => $this->authors->map(fn ($author) => ['id' => $author->id, 'name' => $author->name])),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
