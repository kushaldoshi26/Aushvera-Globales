@extends('layouts.admin')
@section('title', 'AI Studio')

@section('content')
<div class="page-bar">
    <div class="page-bar-title">AI Studio</div>
    <span class="badge {{ $provider === 'template' ? 'badge-pending' : 'badge-active' }}" style="font-size:12px;padding:6px 12px;">
        @if($provider === 'gemini')
            Google Gemini (Live)
        @elseif($provider === 'claude')
            Claude AI (Live)
        @else
            Smart Built-in Mode + Free Image Gen
        @endif
    </span>
</div>

<p class="text-muted text-sm" style="margin-bottom:16px;">
    Generate free product/banner images, write marketing copy drafts, and get actionable insights from your live store data. Nothing is auto-published.
</p>

{{-- Store Snapshot Strip --}}
<div class="card" style="padding:16px 20px;margin-bottom:20px;display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:14px;">
    <div><div class="text-muted text-sm">Active Products</div><strong style="font-size:1.35rem;">{{ $stats['active_products'] }}</strong></div>
    <div><div class="text-muted text-sm">Low Stock (≤10)</div><strong style="font-size:1.35rem;color:{{ $stats['low_stock'] > 0 ? '#d97706' : 'inherit' }};">{{ $stats['low_stock'] }}</strong></div>
    <div><div class="text-muted text-sm">Orders</div><strong style="font-size:1.35rem;">{{ $stats['orders'] }}</strong></div>
    <div><div class="text-muted text-sm">Revenue</div><strong style="font-size:1.35rem;">₹{{ $stats['revenue'] }}</strong></div>
    <div><div class="text-muted text-sm">Live Banners</div><strong style="font-size:1.35rem;">{{ $stats['live_banners'] }}</strong></div>
    <div><div class="text-muted text-sm">Events / Blogs</div><strong style="font-size:1.35rem;">{{ $stats['events'] }} / {{ $stats['blogs'] }}</strong></div>
</div>

{{-- 1. AI Image Generator (Free via Pollinations.ai) --}}
<div class="card" style="padding:22px;margin-bottom:20px;">
    <h3 style="margin-bottom:6px;">AI Image Generator (Free)</h3>
    <p class="text-muted text-sm" style="margin-bottom:14px;">Create studio-style Ayurvedic visuals for banners, products, Instagram posts, or blog cards — no API key needed.</p>
    <div class="admin-form-group">
        <label for="imgPrompt">Describe the image</label>
        <input id="imgPrompt" class="admin-input" maxlength="500" placeholder="e.g. Dark amber herbal dropper bottle surrounded by tulsi leaves and brass spoon">
    </div>
    <div class="grid-2">
        <div class="admin-form-group">
            <label for="imgStyle">Brand style preset</label>
            <select id="imgStyle" class="admin-input">
                <option value="luxury-dark">Dark Luxury Bottle (Obsidian + Gold)</option>
                <option value="botanical-morning">Warm Botanical Morning (Sunrise + Linen)</option>
                <option value="editorial-minimal">Minimal Editorial Studio (Cream Stone)</option>
                <option value="festive-gold">Festive Gold Gift Set (Navy + Brass)</option>
            </select>
        </div>
        <div class="admin-form-group">
            <label for="imgRatio">Size / Format</label>
            <select id="imgRatio" class="admin-input">
                <option value="banner">Home Banner (1280×720 — 16:9)</option>
                <option value="square">Instagram / Product (1024×1024 — 1:1)</option>
                <option value="card">Blog / Event Card (1024×768 — 4:3)</option>
            </select>
        </div>
    </div>
    <div class="flex gap-1" style="flex-wrap:wrap;">
        <button type="button" class="btn btn-primary" id="imgGo">Generate Image</button>
        <button type="button" class="btn btn-outline" id="imgRetry" style="display:none;">New Variation</button>
        <a id="imgOpen" class="btn btn-outline" target="_blank" rel="noopener" style="display:none;">Open / Save Image</a>
        <button type="button" class="btn btn-outline" id="imgCopy" style="display:none;">Copy URL</button>
    </div>
    <div id="imgStatus" class="text-muted text-sm" style="margin-top:10px;"></div>
    <div id="imgWrap" style="margin-top:14px;display:none;max-width:720px;border-radius:10px;overflow:hidden;border:1px solid var(--admin-border,#e5e7eb);background:#17151b;">
        <img id="imgResult" alt="Generated visual" style="width:100%;display:block;">
    </div>
</div>

{{-- 2. AI Copywriting Studio --}}
<div class="card" style="padding:22px;margin-bottom:20px;">
    <h3 style="margin-bottom:6px;">AI Copywriting Studio</h3>
    <p class="text-muted text-sm" style="margin-bottom:14px;">Draft banners, product descriptions, Instagram captions, blogs, events, or customer emails in seconds.</p>
    <div class="grid-2">
        <div class="admin-form-group">
            <label for="aiTask">Draft type</label>
            <select id="aiTask" class="admin-input">
                <option value="banner">Banner text</option>
                <option value="product">Product description</option>
                <option value="instagram">Instagram caption</option>
                <option value="blog">Blog post</option>
                <option value="event">Event announcement</option>
                <option value="email">Customer email</option>
            </select>
        </div>
        <div class="admin-form-group">
            <label for="aiInput">Topic / Brief</label>
            <input id="aiInput" class="admin-input" maxlength="1500" placeholder="e.g. Winter Ashvattha ritual launch offer">
        </div>
    </div>
    <div class="flex gap-1" style="flex-wrap:wrap;">
        <button type="button" class="btn btn-primary" id="aiGo">Write Draft</button>
        <button type="button" class="btn btn-outline" id="aiCopy" style="display:none;">Copy Draft</button>
    </div>
    <pre id="aiOut" style="white-space:pre-wrap;margin-top:12px;display:none;background:#f8f6f1;padding:14px;border-radius:8px;border:1px solid #e5dccb;font-family:inherit;font-size:.93rem;line-height:1.6;"></pre>
    <div id="aiNote" class="text-muted text-sm" style="margin-top:6px;"></div>
</div>

{{-- 3. AI Business Insights --}}
<div class="card" style="padding:22px;">
    <h3 style="margin-bottom:6px;">AI Business Insights</h3>
    <p class="text-muted text-sm" style="margin-bottom:14px;">Analyze your live products, stock levels, orders, banners, and content for actionable next steps.</p>
    <button type="button" class="btn btn-primary" id="insGo">Analyze Store Data</button>
    <pre id="insOut" style="white-space:pre-wrap;margin-top:12px;display:none;background:#f8f6f1;padding:14px;border-radius:8px;border:1px solid #e5dccb;font-family:inherit;font-size:.93rem;line-height:1.6;"></pre>
    <div id="insNote" class="text-muted text-sm" style="margin-top:6px;"></div>
</div>
@endsection

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name=csrf-token]').content;
const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF };
let lastImageUrl = '';
let lastDraft = '';

async function runImage(seed = null) {
    const prompt = document.getElementById('imgPrompt').value.trim();
    if (!prompt) { document.getElementById('imgStatus').textContent = 'Please describe the image first.'; return; }
    const go = document.getElementById('imgGo');
    const retry = document.getElementById('imgRetry');
    const open = document.getElementById('imgOpen');
    const copy = document.getElementById('imgCopy');
    const status = document.getElementById('imgStatus');
    const wrap = document.getElementById('imgWrap');
    const img = document.getElementById('imgResult');

    go.disabled = true; retry.disabled = true;
    status.textContent = 'Generating image… (usually 5–12 seconds)';
    try {
        const res = await fetch('/api/admin/ai/image', {
            method: 'POST', headers,
            body: JSON.stringify({
                prompt,
                style: document.getElementById('imgStyle').value,
                ratio: document.getElementById('imgRatio').value,
                ...(seed ? { seed } : {})
            })
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) { status.textContent = json.message || 'Could not generate image.'; return; }
        lastImageUrl = json.url;
        img.onload = () => {
            status.textContent = `Ready (${json.width}×${json.height}, seed ${json.seed}). Right-click or use Open / Save Image to download, then upload in Banners / Products / Events.`;
            retry.style.display = ''; open.style.display = ''; copy.style.display = '';
        };
        img.onerror = () => {
            status.textContent = 'Image service was busy. Click New Variation to retry.';
            retry.style.display = '';
        };
        open.href = json.url;
        img.src = json.url;
        wrap.style.display = 'block';
    } catch {
        status.textContent = 'Network error while generating image.';
    } finally {
        go.disabled = false; retry.disabled = false;
    }
}

document.getElementById('imgGo').addEventListener('click', () => runImage());
document.getElementById('imgRetry').addEventListener('click', () => runImage(Math.floor(Math.random() * 900000) + 100));
document.getElementById('imgCopy').addEventListener('click', async () => {
    if (!lastImageUrl) return;
    await navigator.clipboard.writeText(lastImageUrl).catch(() => {});
    document.getElementById('imgStatus').textContent = 'Image URL copied!';
});

document.getElementById('aiGo').addEventListener('click', async () => {
    const input = document.getElementById('aiInput').value.trim();
    const out = document.getElementById('aiOut'), note = document.getElementById('aiNote'), copy = document.getElementById('aiCopy');
    if (!input) { note.textContent = 'Please enter a short topic first.'; return; }
    out.style.display = ''; out.textContent = 'Writing…'; note.textContent = ''; copy.style.display = 'none';
    const res = await fetch('/api/admin/assistant/draft', {
        method: 'POST', headers,
        body: JSON.stringify({ task: document.getElementById('aiTask').value, input })
    });
    const json = await res.json().catch(() => ({}));
    if (res.ok) {
        lastDraft = json.draft;
        out.textContent = json.draft;
        note.textContent = json.note || '';
        copy.style.display = '';
    } else {
        out.textContent = json.message || 'Could not write a draft.';
    }
});

document.getElementById('aiCopy').addEventListener('click', async () => {
    if (!lastDraft) return;
    await navigator.clipboard.writeText(lastDraft).catch(() => {});
    document.getElementById('aiNote').textContent = 'Draft copied to clipboard!';
});

document.getElementById('insGo').addEventListener('click', async () => {
    const out = document.getElementById('insOut'), note = document.getElementById('insNote');
    out.style.display = ''; out.textContent = 'Analyzing live store data…'; note.textContent = '';
    const res = await fetch('/api/admin/ai/insights', { method: 'POST', headers });
    const json = await res.json().catch(() => ({}));
    out.textContent = res.ok ? json.insights : (json.message || 'Could not analyze right now.');
    note.textContent = res.ok ? (json.note || '') : '';
});
</script>
@endpush
