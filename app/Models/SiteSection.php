<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSection extends Model
{
    protected $fillable = ['key', 'label', 'title', 'description', 'image_url', 'link_text', 'link_url', 'is_visible'];

    protected $casts = ['is_visible' => 'boolean'];

    private static ?array $rows = null;

    /** Section values with the built-in defaults filled in wherever the admin left a field empty. */
    public static function content(string $key): object
    {
        $default = config("home_sections.$key", []);
        if (self::$rows === null) {
            try {
                self::$rows = static::all()->keyBy('key')->all();
            } catch (\Throwable $e) {
                self::$rows = [];
            }
        }
        $row = self::$rows[$key] ?? null;
        $pick = fn ($field) => filled($row?->$field) ? $row->$field : ($default[$field] ?? null);

        $image = $pick('image_url');
        $link = $pick('link_url');

        return (object) [
            'visible' => $row ? $row->is_visible : true,
            'title' => $pick('title'),
            'description' => $pick('description'),
            'paragraphs' => array_values(array_filter(preg_split('/\R+/', (string) $pick('description')))),
            'image' => $image ? (preg_match('#^https?://#i', $image) ? $image : asset(ltrim($image, '/'))) : null,
            'link_text' => $pick('link_text'),
            'link_url' => $link && preg_match('#^(https?://|/(?!/))#i', $link) ? $link : null,
        ];
    }

    public static function flush(): void
    {
        self::$rows = null;
    }
}
