@extends('layouts.app')
@section('title', 'About — AUSHVERA')

@push('styles')
<style>
.pg-about{--cream: #F5EFE6; --cream-soft: #FAF7F2; --charcoal: #1C1C1C; --text-muted: #5E5E5E; --gold: #C6A45C; --navy: #0D1B2A;}
.pg-about{background: var(--cream); font-family: 'Inter', sans-serif; color: var(--charcoal); position: relative;}
.pg-about .origin-section{padding: 120px 3rem; background: var(--cream-soft);}
.pg-about .origin-grid{max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: center;}
.pg-about .origin-accent{width: 40px; height: 2px; background: var(--gold); margin-bottom: 24px;}
.pg-about .origin-text h2{font-family: 'Cormorant Garamond', serif; font-size: 40px; font-weight: 300; color: var(--charcoal); margin-bottom: 32px; letter-spacing: 1.5px; line-height: 1.3;}
.pg-about .origin-text p{font-size: 17px; line-height: 1.8; color: var(--text-muted); margin-bottom: 24px; letter-spacing: 0.3px; font-weight: 300;}
.pg-about .origin-image{position: relative; padding: 40px; background: linear-gradient(135deg, rgba(198,164,92,0.03), rgba(198,164,92,0.01)); border-radius: 4px;}
.pg-about .origin-image img{width: 100%; height: auto; display: block; border-radius: 2px; box-shadow: 0 30px 80px rgba(13,27,42,0.12);}
.pg-about .standfor-section{padding: 120px 3rem; background: var(--cream);}
.pg-about .standfor-header{text-align: center; margin-bottom: 80px;}
.pg-about .standfor-header h2{font-family: 'Cormorant Garamond', serif; font-size: 40px; font-weight: 300; color: var(--charcoal); margin-bottom: 24px; letter-spacing: 1.5px;}
.pg-about .standfor-divider{width: 60px; height: 1px; background: var(--gold); margin: 0 auto;}
.pg-about .standfor-grid{max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; border-top: 1px solid rgba(198,164,92,0.15); border-bottom: 1px solid rgba(198,164,92,0.15);}
.pg-about .standfor-item{padding: 60px 40px; text-align: center; border-left: 1px solid rgba(198,164,92,0.15); transition: all 0.4s ease;}
.pg-about .standfor-item:first-child{border-left: none;}
.pg-about .standfor-item:hover{background: rgba(198,164,92,0.03);}
.pg-about .standfor-icon{width: 60px; height: 60px; margin: 0 auto 24px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, rgba(198,164,92,0.06), rgba(198,164,92,0.02)); border-radius: 50%; transition: all 0.4s ease;}
.pg-about .standfor-item:hover .standfor-icon{transform: translateY(-4px); box-shadow: 0 8px 20px rgba(198,164,92,0.15);}
.pg-about .standfor-icon svg{width: 28px; height: 28px; stroke: var(--gold); stroke-width: 1.5; fill: none;}
.pg-about .standfor-item h3{font-family: 'Cormorant Garamond', serif; font-size: 22px; font-weight: 400; color: var(--charcoal); margin-bottom: 16px; letter-spacing: 0.5px;}
.pg-about .standfor-item p{font-size: 16px; line-height: 1.7; color: var(--text-muted); letter-spacing: 0.3px; font-weight: 300;}
.pg-about .multi-section{padding: 120px 3rem; background: var(--cream-soft);}
.pg-about .multi-grid{max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 80px; position: relative;}
.pg-about .multi-grid::before{content: ''; position: absolute; left: 50%; top: 0; bottom: 0; width: 1px; background: var(--gold); transform: translateX(-50%);}
.pg-about .section-block h2{font-family: 'Cormorant Garamond', serif; font-size: 32px; font-weight: 300; color: var(--charcoal); margin-bottom: 32px; letter-spacing: 1px;}
.pg-about .section-block h3{font-family: 'Cormorant Garamond', serif; font-size: 20px; font-weight: 400; font-style: italic; color: var(--charcoal); margin-bottom: 12px; letter-spacing: 0.5px;}
.pg-about .section-block p{font-size: 16px; line-height: 1.8; color: var(--charcoal); margin-bottom: 16px; letter-spacing: 0.3px; font-weight: 300;}
.pg-about .approach-number{font-family: 'Cormorant Garamond', serif; font-size: 18px; color: var(--gold); margin-bottom: 8px; font-weight: 300;}
.pg-about .approach-item{margin-bottom: 32px; display: flex; gap: 12px;}
.pg-about .approach-content{flex: 1;}
.pg-about .approach-content h3{margin-bottom: 8px;}
.pg-about .gold-divider-small{width: 50px; height: 1px; background: var(--gold); margin-bottom: 32px;}
.pg-about .divider-gradient{width: 100%; height: 1px; background: var(--gold); margin: 50px 0;}
.pg-about .updates-section{padding:100px 3rem;background:var(--cream)}
.pg-about .updates-inner{max-width:1200px;margin:0 auto}
.pg-about .updates-head{text-align:center;margin-bottom:48px}
.pg-about .updates-head h2{font-family:'Cormorant Garamond',serif;font-size:clamp(2rem,3.4vw,2.6rem);font-weight:300;color:var(--charcoal);letter-spacing:1.2px;margin-bottom:14px}
.pg-about .updates-head p{color:var(--text-muted);max-width:52ch;margin:0 auto}
.pg-about .updates-group{margin-top:44px}
.pg-about .updates-label{font-family:'Playfair Display',serif;font-style:italic;font-size:1.45rem;color:var(--gold);margin-bottom:20px;border-bottom:1px solid rgba(198,164,92,.25);padding-bottom:8px}
.pg-about .updates-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:28px}
.pg-about .update-card{background:#fff;border:1px solid rgba(198,164,92,.2);border-radius:10px;overflow:hidden;box-shadow:0 10px 28px rgba(13,27,42,.06);display:flex;flex-direction:column}
.pg-about .update-card img{width:100%;aspect-ratio:16/10;object-fit:cover}
.pg-about .update-body{padding:22px;display:flex;flex-direction:column;gap:8px;flex:1}
.pg-about .update-meta{font-size:.75rem;letter-spacing:.12em;text-transform:uppercase;color:var(--gold);font-weight:600}
.pg-about .update-card h3{font-family:'Cormorant Garamond',serif;font-size:1.45rem;color:var(--navy);line-height:1.25}
.pg-about .update-card p{font-size:.94rem;line-height:1.65;color:var(--text-muted)}
@media (max-width: 968px){
.pg-about .origin-grid,.pg-about .standfor-grid,.pg-about .multi-grid{grid-template-columns: 1fr;}
.pg-about .updates-grid{grid-template-columns:repeat(2,minmax(0,1fr));}
.pg-about .standfor-item{border-left: none; border-top: 1px solid rgba(198,164,92,0.15);}
.pg-about .standfor-item:first-child{border-top: none;}
.pg-about .multi-grid::before{display: none;}
}
@media (max-width: 768px){
.pg-about .origin-section,.pg-about .standfor-section,.pg-about .multi-section,.pg-about .updates-section{padding: 72px 1.5rem;}
.pg-about .updates-grid{grid-template-columns:1fr;}
.pg-about .standfor-item{padding: 40px 20px;}
}
</style>
@endpush

@section('content')
<section class="page-hero" style="--hero-img:url('{{ asset('img/box-botanicals.webp') }}')">
    <div class="wrap">
        <h1>About AUSHVERA</h1>
        <p class="tagline">Rooted in Wisdom. Refined for the Modern World.</p>
        <div class="rule" style="margin-left:0"></div>
        <p class="lead">Aushvera is a luxury botanical wellness house dedicated to creating plant-based formulations grounded in tradition and elevated by precision.</p>
    </div>
</section>
<div class="pg-about">
    <section class="origin-section">
        <div class="origin-grid">
            <div class="origin-text">
                <div class="origin-accent"></div>
                <h2>A Quiet Beginning</h2>
                <p>Aushvera was founded on a simple yet powerful belief — true wellness does not need reinvention; it needs respect.</p>
                <p>In an age of synthetic shortcuts and loud marketing, we chose a quieter path. A path rooted in ancient botanical knowledge, disciplined formulation, and intentional design.</p>
                <p>Our journey began with a deep appreciation for plant wisdom that has been trusted for centuries. Instead of modernizing nature beyond recognition, we focused on refining it — preserving its integrity while presenting it in a way that fits today's conscious lifestyle.</p>
                <p style="font-style: italic; margin-top: 32px;">Aushvera is not built on trends. It is built on timeless principles.</p>
            </div>
            <div class="origin-image">
                <img src="{{ asset('img/heritage.webp') }}" alt="Botanical heritage" loading="lazy">
            </div>
        </div>
    </section>

    <section class="standfor-section">
        <div class="standfor-header">
            <h2>What We Stand For</h2>
            <div class="standfor-divider"></div>
        </div>
        <div class="standfor-grid">
            <div class="standfor-item">
                <div class="standfor-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C12 2 8 4 8 8C8 10 9 12 12 14C15 12 16 10 16 8C16 4 12 2 12 2Z" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 14C12 14 8 16 8 20C8 22 10 24 12 24C14 24 16 22 16 20C16 16 12 14 12 14Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h3>Plant-First Philosophy</h3>
                <p>Every formulation begins with nature. We prioritize botanical integrity and avoid unnecessary artificial additions.</p>
            </div>
            <div class="standfor-item">
                <div class="standfor-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2L4 7V12C4 16.5 7 20.5 12 22C17 20.5 20 16.5 20 12V7L12 2Z" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3"/></svg>
                </div>
                <h3>Clean-Label Commitment</h3>
                <p>Transparency matters. Our approach favors clarity over complexity, simplicity over exaggeration.</p>
            </div>
            <div class="standfor-item">
                <div class="standfor-icon">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 1V3M12 21V23M4.22 4.22L5.64 5.64M18.36 18.36L19.78 19.78M1 12H3M21 12H23M4.22 19.78L5.64 18.36M18.36 5.64L19.78 4.22" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h3>Discipline in Craftsmanship</h3>
                <p>Luxury is not decoration — it is precision. From extraction methods to packaging details, every step reflects careful execution.</p>
            </div>
            <div class="standfor-item">
                <div class="standfor-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C12 2 8 4 8 8C8 10 9 12 12 14C15 12 16 10 16 8C16 4 12 2 12 2Z" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 8C6 9 4 11 4 14C4 17 6 20 9 21" stroke-linecap="round" stroke-linejoin="round"/><path d="M16 8C18 9 20 11 20 14C20 17 18 20 15 21" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h3>Sustainability &amp; Responsibility</h3>
                <p>Wellness must extend beyond the consumer. Luxury should never compromise ecological respect.</p>
            </div>
        </div>
    </section>

    <section class="multi-section">
        <div class="multi-grid">
            <div class="section-block">
                <h2>Our Approach to Formulation</h2>
                <div class="gold-divider-small"></div>
                <div class="approach-item">
                    <div class="approach-number">1</div>
                    <div class="approach-content">
                        <h3>A Slow Philosophy</h3>
                        <p>Every formulation begins with study, not speed. We prioritize traditional wisdom, evaluate modern standards, and refine through small-batch development.</p>
                    </div>
                </div>
                <div class="approach-item">
                    <div class="approach-number">2</div>
                    <div class="approach-content">
                        <h3>Transparency in Craftsmanship</h3>
                        <p>Our botanical extracts are carefully processed using controlled methods designed to maintain plant integrity while ensuring consistency and quality.</p>
                    </div>
                </div>
                <div class="approach-item">
                    <div class="approach-number">3</div>
                    <div class="approach-content">
                        <h3>Discipline in Craftsmanship</h3>
                        <p>We practice slow formulation. We approach it with care, complexity, and respect for the plant's natural intelligence.</p>
                    </div>
                </div>
                <div class="approach-item">
                    <div class="approach-number">4</div>
                    <div class="approach-content">
                        <h3>Our Vision</h3>
                        <p>To build Aushvera into a globally respected botanical wellness house — where heritage meets innovation, and where Indian plant wisdom is presented with international refinement.</p>
                    </div>
                </div>
            </div>
            <div class="section-block">
                <h2>Our Vision</h2>
                <p>To build Aushvera into a globally respected botanical wellness house — where heritage meets innovation, and where Indian plant wisdom is presented with international refinement.</p>
                <p>We are creating more than products. We are building a legacy designed for longevity.</p>
                <div class="divider-gradient"></div>
                <h2>A Message from the Founder</h2>
                <p>Aushvera represents patience, discipline, and belief in doing things correctly — even when the slower path is harder.</p>
                <p>This brand was created with a long-term perspective. Not to follow trends, but to establish standards.</p>
                <p>Our commitment is simple: Refine nature with integrity. Present it with dignity. Deliver it with responsibility.</p>
                <p style="font-style: italic; margin-top: 32px; font-size: 14px; color: #5E5E5E;">This is only the beginning.</p>
                <p style="font-family: 'Cormorant Garamond', serif; font-size: 15px; font-style: italic; color: var(--charcoal); margin-top: 20px;">— Founder, Aushvera</p>
            </div>
        </div>
    </section>

    @if(($events ?? collect())->isNotEmpty() || ($blogs ?? collect())->isNotEmpty())
    <section class="updates-section" id="events-and-journal">
        <div class="updates-inner">
            <div class="updates-head">
                <h2>Events &amp; Journal</h2>
                <div class="standfor-divider"></div>
                <p style="margin-top:16px;">Latest gatherings, botanical workshops, and stories from the Aushvera house.</p>
            </div>

            @if(($events ?? collect())->isNotEmpty())
            <div class="updates-group">
                <h3 class="updates-label">Latest Events</h3>
                <div class="updates-grid">
                    @foreach($events as $event)
                    <article class="update-card">
                        @if($event->image_src)<img src="{{ $event->image_src }}" alt="{{ $event->title }}" loading="lazy">@endif
                        <div class="update-body">
                            <div class="update-meta">
                                {{ $event->event_date ? $event->event_date->format('d M Y') : 'Upcoming Event' }}
                                @if($event->location) · {{ $event->location }}@endif
                            </div>
                            <h3>{{ $event->title }}</h3>
                            @if($event->summary)<p>{{ $event->summary }}</p>@endif
                            @if($event->body)<p>{{ \Illuminate\Support\Str::limit($event->body, 220) }}</p>@endif
                        </div>
                    </article>
                    @endforeach
                </div>
            </div>
            @endif

            @if(($blogs ?? collect())->isNotEmpty())
            <div class="updates-group">
                <h3 class="updates-label">From the Journal</h3>
                <div class="updates-grid">
                    @foreach($blogs as $blog)
                    <article class="update-card">
                        @if($blog->image_src)<img src="{{ $blog->image_src }}" alt="{{ $blog->title }}" loading="lazy">@endif
                        <div class="update-body">
                            <div class="update-meta">
                                {{ $blog->event_date ? $blog->event_date->format('d M Y') : 'Journal' }}
                                @if($blog->location) · {{ $blog->location }}@endif
                            </div>
                            <h3>{{ $blog->title }}</h3>
                            @if($blog->summary)<p>{{ $blog->summary }}</p>@endif
                            @if($blog->body)<p>{{ \Illuminate\Support\Str::limit($blog->body, 220) }}</p>@endif
                        </div>
                    </article>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </section>
    @endif
</div>
@endsection
