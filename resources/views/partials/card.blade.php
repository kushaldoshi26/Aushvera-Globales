<article class="card">
    <a class="photo" href="{{ route('product', ['id' => $product->id]) }}">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        @if($product->isOutOfStock())<span class="tag">Sold out</span>@endif
    </a>
    <div class="body">
        <h3><a href="{{ route('product', ['id' => $product->id]) }}">{{ $product->name }}</a></h3>
        <p class="muted small">{{ Str::limit($product->description, 90) }}</p>
        <div class="price">₹{{ number_format($product->price, 2) }}@if($product->original_price > $product->price)<span class="was">₹{{ number_format($product->original_price, 2) }}</span>@endif</div>
        <button type="button" class="btn btn-line" data-add="{{ $product->id }}" @disabled($product->isOutOfStock())>{{ $product->isOutOfStock() ? 'Sold out' : 'Add to cart' }}</button>
    </div>
</article>
