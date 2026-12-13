<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'type', 'title', 'summary', 'body', 'event_date', 'location', 'image_url', 'is_published',
    ];

    protected $casts = [
        'event_date' => 'date',
        'is_published' => 'boolean',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getImageSrcAttribute(): ?string
    {
        $img = trim((string) $this->image_url);
        if ($img === '') {
            return null;
        }

        return preg_match('#^https?://#i', $img) ? $img : asset(ltrim($img, '/'));
    }
}
