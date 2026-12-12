@extends('layouts.app')
@section('title', $product->name . ' — AUSHVERA')
@section('description', Str::limit($product->description, 150))
@section('og_image', $product->image_url)
@section('og_type', 'product')

@section('structured_data')
@php
    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => trim(strip_tags((string) $product->description)),
        'image' => [$product->image_url],
        'brand' => ['@type' => 'Brand', 'name' => 'AUSHVERA'],
        'offers' => [
            '@type' => 'Offer',
            'url' => url()->current(),
            'priceCurrency' => 'INR',
            'price' => number_format((float) $product->price, 2, '.', ''),
            'availability' => $product->isOutOfStock() ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
        ],
    ];
    if ($reviews->isNotEmpty()) {
        $productSchema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => round((float) $reviews->avg('rating'), 1),
            'reviewCount' => $reviews->count(),
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection

@section('content')
@php
    $photos = collect([$product->image_url]);
    if (Str::contains(Str::lower($product->name), 'ashvattha')) {
        $photos = $photos->merge(collect(['gift-set', 'box-open', 'bottle-linen', 'bottle-spoon', 'bottle-festive'])->map(fn ($n) => asset("img/$n.webp")))->unique()->take(5);
    }
@endphp
<section class="section">
    <div class="wrap split top">
        <div class="gallery">
            <img class="main" id="mainPhoto" src="{{ $photos->first() }}" alt="{{ $product->name }}">
            @if($photos->count() > 1)
                <div class="thumbs">
                    @foreach($photos as $photo)<button type="button" data-photo="{{ $photo }}" aria-label="Photo {{ $loop->iteration }}" @class(['on' => $loop->first])><img src="{{ $photo }}" alt=""></button>@endforeach
                </div>
            @endif
        </div>
        <div>
            <p class="eyebrow">{{ $product->category->name ?? 'Botanical wellness' }}</p>
            <h1>{{ $product->name }}</h1>
            @if($reviews->isNotEmpty())
                <p><span class="stars">{{ str_repeat('★', (int) round($reviews->avg('rating'))) }}</span> <a href="#reviews" class="small muted">{{ $reviews->count() }} {{ Str::plural('review', $reviews->count()) }}</a></p>
            @endif
            <div class="rule"></div>
            <p style="white-space:pre-line">{{ $product->description }}</p>
            <p style="margin-top:20px" class="price">₹{{ number_format($product->price, 2) }}@if($product->original_price > $product->price)<span class="was">₹{{ number_format($product->original_price, 2) }}</span>@endif</p>

            @if($product->isOutOfStock())
                <p class="alert bad">This product is sold out.</p>
            @else
                <div class="buy">
                    <span class="qty">
                        <button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
                        <input id="buyQty" value="1" readonly aria-label="Quantity">
                        <button type="button" data-step="1" aria-label="Increase quantity">+</button>
                    </span>
                    <button type="button" class="btn" data-add="{{ $product->id }}" data-use-qty>Add to cart</button>
                    <button type="button" class="btn btn-gold" data-add="{{ $product->id }}" data-use-qty data-then="{{ route('cart') }}">Buy now</button>
                </div>
            @endif
            <ul class="ticks"><li>Free shipping across India</li><li>Cash on delivery available</li><li>Damaged items: report within 48 hours (<a href="{{ route('terms') }}">terms</a>)</li></ul>
            <p class="small muted">This is a botanical wellness product, not a medicine. Consult a doctor before use if you are pregnant, nursing or on medication.</p>
        </div>
    </div>
</section>

<section class="section sand" id="reviews">
    <div class="narrow">
        <h2 class="center">Customer Reviews</h2>
        <div class="center"><div class="rule"></div></div>
        @forelse($reviews as $review)
            <div class="review">
                <div class="stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</div>
                <strong>{{ $review->title }}</strong>
                <p>{{ $review->review_text }}</p>
                <p class="small muted">{{ $review->user->name ?? 'Customer' }}@if($review->is_verified_purchase) · Verified purchase @endif</p>
            </div>
        @empty
            <p class="center muted">No reviews yet.</p>
        @endforelse

        <div class="panel" style="margin-top:28px">
            @auth
                <h3>Write a review</h3>
                @include('partials.errors')
                <form method="post" action="{{ route('reviews.store', $product) }}">
                    @csrf
                    <div class="field"><label for="rating">Rating</label>
                        <select id="rating" name="rating" required>@for($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} / 5</option>@endfor</select></div>
                    <div class="field"><label for="title">Title (optional)</label><input id="title" name="title" value="{{ old('title') }}" maxlength="120"></div>
                    <div class="field"><label for="review_text">Your review</label><textarea id="review_text" name="review_text" rows="4" required maxlength="2000">{{ old('review_text') }}</textarea></div>
                    <button class="btn" type="submit">Submit review</button>
                </form>
            @else
                <p class="center"><a href="{{ route('login') }}">Sign in</a> to write a review.</p>
            @endauth
        </div>
    </div>
</section>

@if($related->isNotEmpty())
<section class="section">
    <div class="wrap">
        <h2 class="center">You may also like</h2>
        <div class="center"><div class="rule"></div></div>
        <div class="grid">@foreach($related as $product) @include('partials.card') @endforeach</div>
    </div>
</section>
@endif
@endsection
