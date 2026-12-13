@extends('layouts.app')

@push('styles')
<style>
.pg-home{--navy:#0B1C2D;--gold:#B8964C;--gold-light:#D4AF6A;--cream:#F7F4EE;--beige:#E8E3D8;--ink:#4A4A4A;color:#4A4A4A;font-weight:300}
.pg-home .section{padding:8rem 0;background:var(--cream)}
.pg-home .section.dark{background:var(--navy)}
.pg-home .section.sand{background:var(--beige)}
.pg-home .section.collection-band{background:var(--beige)}
.pg-home h2.caps{font-family:'Cinzel',serif;font-weight:400;font-variant:normal;text-transform:none;letter-spacing:.04em;font-size:clamp(1.6rem,3vw,2.5rem)}
.pg-home .dark h2.caps{color:var(--cream)}
.pg-home .ritual-step .num{display:flex;align-items:center;justify-content:center;width:60px;height:60px;margin:0 auto 2rem;border:2px solid var(--gold);border-radius:50%;font:400 1.5rem 'Playfair Display',serif;color:var(--gold)}
.pg-home .showcase h2.caps{font-size:clamp(2.2rem,4.4vw,3.5rem);color:#000}
.pg-home .showcase .subline{font:italic 400 1.4rem 'Playfair Display',serif;color:#000;margin:1rem 0 2.5rem}
.pg-home .showcase .ticks{list-style:none;margin:0 0 2.5rem}
.pg-home .showcase .ticks li{position:relative;padding:.8rem 0 .8rem 2rem;font-size:1.15rem;color:#000}
.pg-home .showcase .ticks li::before{content:"•";position:absolute;left:0;color:var(--gold);font-size:1.5rem;line-height:1.3}
.pg-home .showcase img{box-shadow:0 30px 70px rgba(11,28,45,.2)}
@media(max-width:768px){.pg-home .section{padding:4rem 0}}
</style>
@endpush

@section('content')
@if($banners->isNotEmpty())
<section class="banner-carousel" data-banner-carousel aria-roledescription="carousel" aria-label="Featured offers">
    <div class="bc-viewport">
        @foreach($banners as $i => $banner)
            <div class="bc-slide {{ $i === 0 ? 'is-active' : '' }}" data-seconds="{{ $banner->rotation_time ?: 5 }}"
                 role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ $banners->count() }}" @if($i !== 0) aria-hidden="true" @endif>
                @php($pic = '<picture>'.($banner->mobile_image_src ? '<source media="(max-width:600px)" srcset="'.e($banner->mobile_image_src).'">' : '').'<img src="'.e($banner->image_src).'" alt="'.e($banner->title).'"'.($i !== 0 ? ' loading="lazy"' : '').'></picture>')
                @if($banner->safe_link && !$banner->hasText())
                    <a href="{{ $banner->safe_link }}" @if($i !== 0) tabindex="-1" @endif>{!! $pic !!}</a>
                @else
                    {!! $pic !!}
                @endif
                @if($banner->hasText())
                    <div class="bc-text">
                        <div class="bc-ornament" aria-hidden="true"><span></span><svg viewBox="0 0 24 24"><path d="M12 2L14.6 9.4L22 12L14.6 14.6L12 22L9.4 14.6L2 12L9.4 9.4L12 2Z"/></svg><span></span></div>
                        @if($banner->subtitle)<p class="bc-sub">{{ $banner->subtitle }}</p>@endif
                        <h2>{{ $banner->title }}</h2>
                        @if($banner->description)<p class="bc-desc">{{ $banner->description }}</p>@endif
                        <div class="bc-ornament bc-ornament-sm" aria-hidden="true"><span></span><svg viewBox="0 0 24 24"><path d="M12 2L14.6 9.4L22 12L14.6 14.6L12 22L9.4 14.6L2 12L9.4 9.4L12 2Z"/></svg><span></span></div>
                        @if($banner->button_text && $banner->safe_link)<a class="btn bc-btn" href="{{ $banner->safe_link }}" @if($i !== 0) tabindex="-1" @endif>{{ $banner->button_text }}</a>@endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
    @if($banners->count() > 1)
        <div class="bc-dots" role="tablist" aria-label="Choose banner">
            @foreach($banners as $i => $banner)
                <button type="button" class="bc-dot {{ $i === 0 ? 'is-active' : '' }}" role="tab" aria-label="Show banner {{ $i + 1 }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"></button>
            @endforeach
        </div>
    @endif
</section>
@else
<section class="hero">
    <div class="wrap">
        <p class="eyebrow">Ashvattha™ Classic</p>
        <h1>Wellness, Refined by Nature.</h1>
        <p>Rooted in ancient botanical wisdom, crafted for the modern world.</p>
        <a class="btn btn-gold" href="{{ route('products') }}">Shop now</a>
        <a class="btn btn-line" href="{{ route('ritual') }}">Explore the ritual</a>
    </div>
</section>
@endif
<div class="perks"><ul class="wrap"><li>Free shipping across India</li><li>Cash on delivery</li><li>Plant-first formulation</li></ul></div>

<div class="pg-home">
@php($sec = \App\Models\SiteSection::content('heritage'))
@if($sec->visible)
<section class="section">
    <div class="wrap split">
        <div>
            <h2 class="caps">{{ $sec->title }}</h2>
            @foreach($sec->paragraphs as $para)<p @if($loop->first) style="margin-top:28px" @endif>{{ $para }}</p>@endforeach
            @if($sec->link_url && $sec->link_text)<p style="margin-top:36px"><a class="btn btn-line" href="{{ $sec->link_url }}">{{ $sec->link_text }}</a></p>@endif
        </div>
        <figure class="howto">
            <figcaption class="howto-title">How to use Ashvattha Classic</figcaption>
            @foreach([['step-1', 'Pour warm water into a cup'], ['step-2', 'Add 1 dropper of Ashvattha'], ['step-3', 'Stir and sip slowly']] as [$img, $caption])
                <div class="howto-step">
                    <img src="{{ asset("img/$img.webp") }}" alt="{{ $caption }}" loading="lazy">
                    <p>{{ $caption }}</p>
                </div>
            @endforeach
        </figure>
    </div>
</section>
@endif

@php($sec = \App\Models\SiteSection::content('philosophy'))
@if($sec->visible)
<section class="section dark">
    <div class="wrap center">
        <h2 class="caps">{{ $sec->title }}</h2>
        <div class="three" style="margin-top:56px">
            @foreach([['purity', 'Plant-First Formulation', 'Botanicals chosen for their time-tested efficacy, not trends.'], ['legacy', 'Clean-Label Integrity', 'Every ingredient listed. No proprietary blends. Total transparency.'], ['precision', 'Timeless Presentation', 'Designed to endure beyond seasons, campaigns, and hype.']] as [$icon, $title, $text])
                <div class="pillar"><img src="{{ asset("img/$icon.webp") }}" alt="" loading="lazy"><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
            @endforeach
        </div>
    </div>
</section>
@endif

@php($sec = \App\Models\SiteSection::content('purity'))
@if($sec->visible)
<section class="section">
    <div class="wrap center">
        <h2 class="caps">{{ $sec->title }}</h2>
        <div class="rule"></div>
        @if($sec->description)<p class="muted" style="max-width:62ch;margin-inline:auto">{{ $sec->description }}</p>@endif
        <div class="purity">
            @foreach([['Water-Based Extraction', 'No harsh chemicals. Only pure water extraction to preserve the natural essence of each botanical.'], ['Third-Party Tested', 'Every batch undergoes rigorous testing for purity, potency, and safety by independent laboratories.'], ['Sustainable Sourcing', 'We partner with regenerative farms that honor the earth and support local communities.'], ['No Artificial Additives', 'Zero preservatives, fillers, or synthetic ingredients. Only what nature intended.']] as [$title, $text])
                <div><h3>{{ $title }}</h3><p class="muted">{{ $text }}</p></div>
            @endforeach
        </div>
    </div>
</section>

@endif

@php($sec = \App\Models\SiteSection::content('collection'))
@if($sec->visible)
<section class="section collection-band">
    <div class="wrap">
        <div class="center">
            <h2 class="caps">{{ $sec->title }}</h2>
            <div class="rule"></div>
        </div>
        @if($products->isEmpty())
            <p class="center muted">New products are coming soon.</p>
        @else
            <div class="grid collection">@foreach($products as $product) @include('partials.card') @endforeach</div>
            <p class="center" style="margin-top:40px">@if($sec->link_url && $sec->link_text)<a class="btn btn-line" href="{{ $sec->link_url }}">{{ $sec->link_text }}</a>@endif</p>
        @endif
    </div>
</section>
@endif

@php($sec = \App\Models\SiteSection::content('showcase'))
@if($sec->visible)
<section class="section showcase">
    <div class="wrap split">
        <div>
            <h2 class="caps">{{ $sec->title }}</h2>
            @if($sec->description)<p class="subline">{{ $sec->description }}</p>@endif
            <ul class="ticks"><li>Naturally calming</li><li>Traditionally respected</li><li>Designed for daily rituals</li></ul>
            @if($sec->link_url && $sec->link_text)<a class="btn btn-gold" href="{{ $sec->link_url }}">{{ $sec->link_text }}</a>@endif
        </div>
        <img src="{{ $sec->image ?: asset('img/gift-set.webp') }}" alt="Ashvattha Classic box, bottle and cup" loading="lazy">
    </div>
</section>
@endif

@php($sec = \App\Models\SiteSection::content('ritual'))
@if($sec->visible)
<section class="section sand">
    <div class="wrap center">
        <h2 class="caps">{{ $sec->title }}</h2>
        <div class="rule"></div>
        <div class="three" style="margin-top:44px">
            @foreach([['Morning Intention', 'Begin each day with a moment of stillness and a cup of Ashvattha™.'], ['Mindful Preparation', 'Steep with care. Let the ritual slow you down, even for a moment.'], ['Consistent Practice', 'Wellness unfolds over time. Commit to the practice, not the pressure.']] as [$title, $text])
                <div class="ritual-step"><span class="num">{{ $loop->iteration }}</span><h3>{{ $title }}</h3><p class="muted">{{ $text }}</p></div>
            @endforeach
        </div>
        @if($sec->link_url && $sec->link_text)<p style="margin-top:44px"><a class="btn btn-line" href="{{ $sec->link_url }}">{{ $sec->link_text }}</a></p>@endif
    </div>
</section>
@endif
</div>
@endsection

@if($banners->count() > 1)
@push('scripts')
<script>
(function () {
    var root = document.querySelector('[data-banner-carousel]');
    if (!root) return;
    var slides = Array.prototype.slice.call(root.querySelectorAll('.bc-slide'));
    var dots = Array.prototype.slice.call(root.querySelectorAll('.bc-dot'));
    if (slides.length < 2) return;

    var index = 0, timer = null, paused = false;

    function show(n) {
        index = (n + slides.length) % slides.length;
        slides.forEach(function (slide, i) {
            var on = i === index;
            slide.classList.toggle('is-active', on);
            slide.setAttribute('aria-hidden', on ? 'false' : 'true');
            var link = slide.querySelector('a');
            if (link) { if (on) link.removeAttribute('tabindex'); else link.setAttribute('tabindex', '-1'); }
        });
        dots.forEach(function (dot, i) {
            dot.classList.toggle('is-active', i === index);
            dot.setAttribute('aria-selected', i === index ? 'true' : 'false');
        });
    }

    // Each banner is shown for its own rotation_time (seconds).
    function delay() {
        var s = parseInt(slides[index].getAttribute('data-seconds'), 10);
        return (s > 0 ? s : 5) * 1000;
    }

    function schedule() {
        clearTimeout(timer);
        if (paused || document.hidden) return;
        timer = setTimeout(function () { show(index + 1); schedule(); }, delay());
    }

    function pause() { paused = true; clearTimeout(timer); }
    function resume() { paused = false; schedule(); }

    root.addEventListener('mouseenter', pause);
    root.addEventListener('mouseleave', resume);
    root.addEventListener('focusin', pause);
    root.addEventListener('focusout', resume);
    document.addEventListener('visibilitychange', schedule);

    dots.forEach(function (dot, i) {
        dot.addEventListener('click', function () { show(i); schedule(); });
    });

    schedule();
})();
</script>
@endpush
@endif
