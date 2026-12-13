<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Post;
use Illuminate\Database\Seeder;

class DefaultContentSeeder extends Seeder
{
    public function run(): void
    {
        if (Banner::count() === 0) {
            Banner::create([
                'title' => 'Wellness, Refined by Nature.',
                'subtitle' => 'Ashvattha™ Classic',
                'description' => 'Rooted in ancient botanical wisdom, crafted for the modern world.',
                'button_text' => 'Shop now',
                'image_url' => 'img/banner-classic.webp',
                'mobile_image_url' => 'img/banner-classic-m.webp',
                'link_url' => '/products',
                'display_order' => 0,
                'rotation_time' => 5,
                'is_active' => true,
            ]);
        }

        if (Post::count() === 0) {
            Post::create([
                'type' => 'event',
                'title' => 'Botanical Wellness Tasting',
                'summary' => 'Experience Ashvattha™ Classic and explore our sourcing philosophy in person.',
                'body' => 'Join us for a calm guided ritual session featuring warm herbal infusions, botanical sourcing stories, and Q&A with the Aushvera team.',
                'event_date' => now()->addDays(14)->toDateString(),
                'location' => 'Gandhidham, Gujarat',
                'image_url' => 'img/box-open.webp',
                'is_published' => true,
            ]);
            Post::create([
                'type' => 'blog',
                'title' => 'The Quiet Power of a Daily Herbal Ritual',
                'summary' => 'Why slow, intentional mornings matter more than hurried routines.',
                'body' => 'Ancient botanical wisdom reminds us that consistency and calm are the foundations of daily balance. Start with warm water, slow breathing, and a mindful cup.',
                'event_date' => now()->toDateString(),
                'location' => 'Ayurveda Journal',
                'image_url' => 'img/bottle-linen.webp',
                'is_published' => true,
            ]);
        }
    }
}
