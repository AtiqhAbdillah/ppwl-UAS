<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookLookupEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_genres_and_publishers_endpoints_count_only_published_books(): void
    {
        $user = User::factory()->create();
        $author = Author::create(['name' => 'Penulis Contoh']);
        $genre = Genre::create(['name' => 'Fiksi']);
        $publisher = Publisher::create(['name' => 'Penerbit Contoh']);

        foreach ([
            ['title' => 'Buku Terbit', 'slug' => 'buku-terbit', 'is_published' => true],
            ['title' => 'Buku Draft', 'slug' => 'buku-draft', 'is_published' => false],
        ] as $bookData) {
            Book::create($bookData + [
                'author_id' => $author->id,
                'genre_id' => $genre->id,
                'publisher_id' => $publisher->id,
                'created_by' => $user->id,
            ]);
        }

        $this->getJson('/api/genres')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Fiksi')
            ->assertJsonPath('data.0.books_count', 1);

        $this->getJson('/api/publishers')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Penerbit Contoh')
            ->assertJsonPath('data.0.books_count', 1);
    }
}
