<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'slug'         => $this->slug,
            'isbn'         => $this->isbn,
            'description'  => $this->description,
            'cover_path'   => $this->cover_path,
            'cover_url'    => $this->cover_path
                ? asset('assets/images/books/' . $this->cover_path)
                : 'https://placehold.co/400x600?text=No+Cover',
            'is_published' => (bool) $this->is_published,
            'author'       => $this->whenLoaded('author', fn () => [
                'id'   => $this->author->id,
                'name' => $this->author->name,
            ]),
            'publisher'    => $this->whenLoaded('publisher', fn () => [
                'id'   => $this->publisher->id,
                'name' => $this->publisher->name,
            ]),
            'genre'        => $this->whenLoaded('genre', fn () => [
                'id'   => $this->genre->id,
                'name' => $this->genre->name,
            ]),
            'created_at'   => $this->created_at?->toISOString(),
            'updated_at'   => $this->updated_at?->toISOString(),
        ];
    }
}
