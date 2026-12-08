<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'title'              => $this->title,
            'slug'               => $this->slug,
            'category'           => $this->category,
            'published_at'       => $this->published_at,
            'excerpt'            => $this->excerpt,
            'content'            => $this->when(
                $request->routeIs('api.publications.show') || $request->boolean('with_content'),
                $this->content
            ),
            'featured_image_path' => $this->featured_image_path,
            'featured_image_url'  => $this->featured_image_path
                ? asset('assets/images/publications/' . $this->featured_image_path)
                : 'https://placehold.co/600x400?text=No+Image',
            'gallery_images'      => $this->whenLoaded('galleryImages', fn () => $this->galleryImages->map(fn ($image) => [
                'id'  => $image->id,
                'url' => asset('assets/images/publications/' . $image->image_path),
            ])->values()),
            'status'             => $this->status,
            'author'             => $this->whenLoaded('user', fn () => [
                'id'   => $this->user->id,
                'name' => $this->user->name,
            ]),
            'created_at'         => $this->created_at?->toISOString(),
            'updated_at'         => $this->updated_at?->toISOString(),
        ];
    }
}
