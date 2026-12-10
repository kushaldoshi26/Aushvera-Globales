<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'title', 'image_url', 'link_url', 'display_order', 'rotation_time',
        'start_date', 'end_date', 'is_active',
        'mobile_image_url', 'subtitle', 'description', 'button_text',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
        'rotation_time' => 'integer',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    protected $appends = ['image_src', 'mobile_image_src'];

    /** Banners that are switched on and inside their start/end window, in display order. */
    public function scopeLive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $now))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $now))
            ->orderBy('display_order')
            ->orderBy('id');
    }

    /** Absolute URL for the stored image (media/ID, a public path or a full URL). */
    public function getImageSrcAttribute(): string
    {
        $image = trim((string) $this->image_url);

        if (preg_match('#^https?://#i', $image)) {
            return $image;
        }

        return asset(ltrim($image, '/'));
    }

    public function getMobileImageSrcAttribute(): ?string
    {
        $image = trim((string) $this->mobile_image_url);
        if ($image === '') {
            return null;
        }

        return preg_match('#^https?://#i', $image) ? $image : asset(ltrim($image, '/'));
    }

    public function hasText(): bool
    {
        return filled($this->subtitle) || filled($this->description) || (filled($this->button_text) && $this->safe_link);
    }

    /** Only same-site paths and http(s) links are allowed, so a banner can never carry a javascript: URL. */
    public function getSafeLinkAttribute(): ?string
    {
        $link = trim((string) $this->link_url);

        return preg_match('#^(https?://|/(?!/))#i', $link) ? $link : null;
    }
}
