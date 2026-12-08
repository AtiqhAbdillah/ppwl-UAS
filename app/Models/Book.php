<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    public const CONDITIONS = [
        'Baik',
        'Tidak Tersedia',
    ];

    /**
     * Get default conditions merged with any custom conditions stored in books.
     *
     * @return array<int, string>
     */
    public static function allConditions(): array
    {
        $existing = self::whereNotNull('condition')
            ->where('condition', '!=', '')
            ->distinct()
            ->pluck('condition')
            ->toArray();

        return array_values(array_unique(array_merge(self::CONDITIONS, $existing)));
    }

    protected $fillable = [
        'title',
        'slug',
        'author_id',
        'publisher_id',
        'genre_id',
        'description',
        'isbn',
        'condition',
        'cover_path',
        'is_published',
        'created_by',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function author()
    {
        return $this->belongsTo(Author::class, 'author_id');
    }

    public function publisher()
    {
        return $this->belongsTo(Publisher::class, 'publisher_id');
    }

    public function genre()
    {
        return $this->belongsTo(Genre::class, 'genre_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
