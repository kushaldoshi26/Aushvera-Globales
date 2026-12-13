@extends('layouts.app')
@section('title', 'Shop — AUSHVERA')

@section('content')
<section class="section">
    <div class="wrap">
        <h1 class="center title-classic" style="margin-bottom:32px">Our Products</h1>
        <form class="filters" method="get" action="{{ route('products') }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search products" aria-label="Search products">
            @if($categories->isNotEmpty())
                <select name="category" aria-label="Category">
                    <option value="">All categories</option>
                    @foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach
                </select>
            @endif
            <select name="sort" aria-label="Sort by">
                <option value="">Newest first</option>
                <option value="price_low" @selected(request('sort') === 'price_low')>Price: low to high</option>
                <option value="price_high" @selected(request('sort') === 'price_high')>Price: high to low</option>
            </select>
            <button class="btn" type="submit">Apply</button>
        </form>

        @if($products->isEmpty())
            <p class="center muted">No products found. <a href="{{ route('products') }}">Show everything</a></p>
        @else
            <div class="grid">@foreach($products as $product) @include('partials.card') @endforeach</div>
        @endif

        @if($products->hasPages())
            <div class="pager">
                @if(!$products->onFirstPage())<a class="btn btn-line" href="{{ $products->previousPageUrl() }}">Previous</a>@endif
                <span class="muted small">Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>
                @if($products->hasMorePages())<a class="btn btn-line" href="{{ $products->nextPageUrl() }}">Next</a>@endif
            </div>
        @endif
    </div>
</section>
@endsection
