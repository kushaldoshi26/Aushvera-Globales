<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Services\Assistant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiStudioController extends Controller
{
    public function index(Assistant $assistant)
    {
        $stats = $this->stats();
        $provider = $assistant->provider();

        return view('admin.ai-studio', compact('stats', 'provider'));
    }

    public function insights(Assistant $assistant)
    {
        $stats = $this->stats();
        $provider = $assistant->provider();

        $summary = "Store snapshot for AUSHVERA (Ayurvedic botanical wellness brand):\n"
            ."- Active products: {$stats['active_products']} (Hidden: {$stats['hidden_products']}, Low stock <= 10: {$stats['low_stock']})\n"
            ."- Orders: {$stats['orders']} | Revenue: ₹{$stats['revenue']}\n"
            ."- Live banners: {$stats['live_banners']}\n"
            ."- Published events: {$stats['events']} | Published blogs: {$stats['blogs']}\n"
            ."- Low stock items: ".($stats['low_stock_names'] ?: 'None');

        $text = null;
        if ($provider !== 'template') {
            $text = $assistant->draft(
                'email',
                "Instead of an email, act as a concise e-commerce growth advisor. Give 4 short bullet-point actionable suggestions based ONLY on this data:\n{$summary}"
            );
        }

        if (!$text) {
            $tips = [];
            if ($stats['low_stock'] > 0) {
                $tips[] = "Restock alert: {$stats['low_stock']} product(s) are low on stock ({$stats['low_stock_names']}). Replenish before running promotions.";
            } else {
                $tips[] = "Stock health looks good across {$stats['active_products']} active products. Consider highlighting a bestseller on the home banner.";
            }
            if ($stats['orders'] === 0) {
                $tips[] = "First-order push: Share your store link on Instagram/WhatsApp with a short Ashvattha™ Classic ritual video and COD highlight.";
            } else {
                $tips[] = "Momentum: {$stats['orders']} order(s) totaling ₹{$stats['revenue']}. Follow up with customers for reviews to boost social proof.";
            }
            if ($stats['events'] === 0 || $stats['blogs'] === 0) {
                $tips[] = "Content gap: Add fresh Events or Journal blogs in Events & Blogs so the About page stays active for visitors and SEO.";
            } else {
                $tips[] = "Content ready: {$stats['events']} event(s) and {$stats['blogs']} blog(s) are live on About. Repurpose them into Instagram captions using the Copy Studio above.";
            }
            if ($stats['live_banners'] <= 1) {
                $tips[] = "Banner test: Add a second seasonal banner (e.g., Festive Gift Set) so the home carousel rotates and keeps returning visitors engaged.";
            }
            $text = implode("\n\n", array_map(fn ($t, $i) => ($i + 1).'. '.$t, $tips, array_keys($tips)));
        }

        return response()->json([
            'insights' => $text,
            'provider' => $provider,
            'note' => $provider === 'template'
                ? 'Smart rule-based insights from live store data (add free GEMINI_API_KEY for full Gemini AI).'
                : 'Generated from live store data using '.($provider === 'gemini' ? 'Google Gemini' : 'Claude AI').'.',
        ]);
    }

    public function generateImage(Request $request)
    {
        $data = $request->validate([
            'prompt' => 'required|string|max:500',
            'style' => 'required|in:luxury-dark,botanical-morning,editorial-minimal,festive-gold',
            'ratio' => 'required|in:banner,square,card',
            'seed' => 'nullable|integer|min:1|max:999999',
        ]);

        $styleSuffix = match ($data['style']) {
            'luxury-dark' => 'moody obsidian dark background, warm gold rim lighting, luxury ayurvedic botanical photography, ultra clean, photorealistic, high contrast, negative space on left',
            'botanical-morning' => 'golden sunrise garden light, warm natural linen fabric, dried herbs and brass spoon, luxury wellness photography, serene photorealistic',
            'editorial-minimal' => 'soft cream stone pedestal, studio lighting, minimalist luxury apothecary aesthetic, botanical shadows, crisp photorealistic',
            'festive-gold' => 'deep navy velvet and warm gold accents, celebratory luxury gift presentation, refined brass details, dramatic studio lighting, photorealistic',
        };

        [$width, $height] = match ($data['ratio']) {
            'banner' => [1280, 720],
            'square' => [1024, 1024],
            'card' => [1024, 768],
        };

        $seed = $data['seed'] ?? random_int(100, 99999);
        $fullPrompt = trim($data['prompt']).', '.$styleSuffix.', no text, no watermark, no logo';
        $url = 'https://image.pollinations.ai/prompt/'.rawurlencode($fullPrompt)
            ."?width={$width}&height={$height}&seed={$seed}&nologo=true";

        return response()->json([
            'url' => $url,
            'prompt' => $fullPrompt,
            'width' => $width,
            'height' => $height,
            'seed' => $seed,
            'filename' => Str::slug(Str::limit($data['prompt'], 36, ''))."-{$seed}.jpg",
        ]);
    }

    private function stats(): array
    {
        $lowStockItems = Product::where('is_active', true)->whereNotNull('stock')->where('stock', '<=', 10)->pluck('name');

        return [
            'active_products' => Product::where('is_active', true)->count(),
            'hidden_products' => Product::where('is_active', false)->count(),
            'low_stock' => $lowStockItems->count(),
            'low_stock_names' => $lowStockItems->take(4)->implode(', '),
            'orders' => Order::count(),
            'revenue' => number_format((float) Order::sum('total_amount'), 2, '.', ''),
            'live_banners' => Banner::live()->count(),
            'events' => Post::published()->where('type', 'event')->count(),
            'blogs' => Post::published()->where('type', 'blog')->count(),
        ];
    }
}
