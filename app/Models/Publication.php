<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\File;

class Publication extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (Publication $publication): void {
            foreach ($publication->galleryImages as $image) {
                $path = public_path('assets/images/publications/'.$image->image_path);
                if (File::exists($path)) {
                    File::delete($path);
                }
            }
        });
    }

    protected $guarded = ['id'];

    protected $casts = [
        'published_at' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function galleryImages(): HasMany
    {
        return $this->hasMany(PublicationImage::class)->orderBy('id');
    }
}
