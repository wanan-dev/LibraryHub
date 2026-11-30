<?php

declare(strict_types=1);

namespace App\Tasks;

class Genre
{
    public function __construct(
        private array $artists,
        private int $genre_id,
        private string $name,
    ) {}

    public function addArtist(Artist $artist): void
    {
        $this->artists[$artist->id] = $artist;
    }

    public function removeArtist(int $id): void
    {
        unset($this->artists[$id]);
    }

    public function searchArtist(string $name): ?Artist
    {
        foreach ($this->artists as $artist) {
            if ($artist->name === $name) {
                return $artist;
            }
        }

        return null;
    }

    public function getArtists(): array
    {
        return array_values($this->artists);
    }
}
