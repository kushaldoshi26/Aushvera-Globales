@extends('layouts.app')
@section('title', 'The Ritual — AUSHVERA')

@push('styles')
<style>
.pg-ritual{background:#F5EFE6;font:400 17px/1.8 'Inter',sans-serif;color:#5E5E5E}
.pg-ritual h1,.pg-ritual h2,.pg-ritual h3{font-family: 'Cormorant Garamond', serif; font-weight: 300; color: #1C1C1C; letter-spacing: 1px; line-height: 1.2;}
.pg-ritual .rit-hero{text-align: center; padding: 140px 40px 120px; max-width: 900px; margin: 0 auto;}
.pg-ritual .rit-hero h1{font-size: 68px; margin-bottom: 24px; text-transform: uppercase; letter-spacing: 3px;}
.pg-ritual .rit-hero .rit-tagline{font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: 32px; color: #1C1C1C; margin-bottom: 40px;}
.pg-ritual .rit-hero p:not(.rit-tagline){max-width: 700px; margin: 0 auto 40px; font-size: 17px;}
.pg-ritual .rit-divider{width: 60px; height: 1px; background-color: #C6A45C; margin: 0 auto;}
.pg-ritual .rit-section{max-width: 1200px; margin: 0 auto; padding: 120px 40px;}
.pg-ritual .rit-two-column{display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: center;}
.pg-ritual .rit-section-number{font-family: 'Cormorant Garamond', serif; font-size: 72px; color: #C6A45C; opacity: 0.4; font-weight: 300; margin-bottom: 16px; line-height: 1;}
.pg-ritual .rit-section-title{font-size: 38px; margin-bottom: 32px;}
.pg-ritual .rit-section-text p{margin-bottom: 24px;}
.pg-ritual .rit-section-image{width: 100%; height: 500px; object-fit: cover; border-radius: 4px; display: block;}
.pg-ritual .rit-step-section{padding: 80px 0;}
.pg-ritual .rit-reverse{direction: rtl;}
.pg-ritual .rit-reverse > *{direction: ltr;}
.pg-ritual .rit-practice-list{list-style: none; margin: 32px 0; padding: 0;}
.pg-ritual .rit-practice-list li{padding: 12px 0; padding-left: 24px; position: relative;}
.pg-ritual .rit-practice-list li::before{content: '•'; position: absolute; left: 0; color: #C6A45C; font-size: 20px;}
.pg-ritual .rit-practice-quote{font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: 20px; color: #1C1C1C; margin-top: 40px;}
.pg-ritual .rit-final-section{text-align: center; max-width: 800px; margin: 0 auto; padding: 120px 40px;}
.pg-ritual .rit-final-section h2{font-size: 40px; margin-bottom: 32px;}
.pg-ritual .rit-final-section p{margin-bottom: 24px;}
.pg-ritual .rit-final-divider{width: 60px; height: 1px; background-color: #C6A45C; margin: 40px auto 0;}
@media (max-width: 968px){
.pg-ritual .rit-two-column{grid-template-columns: 1fr; gap: 40px;}
.pg-ritual .rit-reverse{direction: ltr;}
.pg-ritual .rit-hero h1{font-size: 48px;}
.pg-ritual .rit-hero .rit-tagline{font-size: 24px;}
.pg-ritual .rit-section-title{font-size: 32px;}
.pg-ritual .rit-section{padding: 80px 24px;}
}
@media(max-width:968px){.pg-ritual .rit-section-image{height:320px}.pg-ritual .rit-two-column>div:has(>img){order:2}}
</style>
@endpush

@section('content')
<div class="pg-ritual">
        <section class="rit-hero">
            <h1>THE RITUAL</h1>
            <p class="rit-tagline">Not a Routine. A Return.</p>
            <p>In a world that moves quickly, ritual brings us back to stillness. The Aushvera ritual is not about complexity. It is about presence. A simple moment. Done consistently. Done consciously.</p>
            <div class="rit-divider"></div>
        </section>

        <section class="rit-section">
            <div class="rit-two-column">
                <div>
                    <div class="rit-section-number">1</div>
                    <h2 class="rit-section-title">Why Ritual Matters</h2>
                    <div class="rit-section-text">
                        <p>Wellness is not built in dramatic shifts. It is shaped through daily discipline. A ritual transforms an action into intention. It creates pause in a busy day.</p>
                        <p>It anchors the mind before the world begins — or after it settles. Aushvera is designed to become part of that rhythm.</p>
                    </div>
                </div>
                <div>
                    <img class="rit-section-image" src="{{ asset('img/box-open.webp') }}" alt="Ashvattha Classic gift box" style="object-position:center" loading="lazy">
                </div>
            </div>
        </section>

        <section class="rit-section rit-step-section" style="padding-top: 0;">
            <div class="rit-two-column">
                <div>
                    <div class="rit-section-number">2</div>
                    <h2 class="rit-section-title">Step 1 — Prepare</h2>
                    <div class="rit-section-text">
                        <p>Pour warm water or milk into a clean cup. Choose a quiet moment — morning clarity or evening stillness.</p>
                    </div>
                </div>
                <div>
                    <img class="rit-section-image" src="{{ asset('img/step-1.webp') }}" alt="Warm water poured into a cup" style="object-position:center" loading="lazy">
                </div>
            </div>
        </section>

        <section class="rit-section rit-step-section">
            <div class="rit-two-column rit-reverse">
                <div>
                    <img class="rit-section-image" src="{{ asset('img/step-2.webp') }}" alt="A dropper of Ashvattha added to the cup" style="object-position:78% center" loading="lazy">
                </div>
                <div>
                    <div class="rit-section-number">3</div>
                    <h2 class="rit-section-title">Step 2 — Add</h2>
                    <div class="rit-section-text">
                        <p>Add one measured dropper of Ashvattha™. Watch the infusion blend gently.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="rit-section rit-step-section">
            <div class="rit-two-column">
                <div>
                    <div class="rit-section-number">4</div>
                    <h2 class="rit-section-title">Step 3 — Pause</h2>
                    <div class="rit-section-text">
                        <p>Before sipping, take one slow breath. Allow the aroma and warmth to ground you.</p>
                    </div>
                </div>
                <div>
                    <img class="rit-section-image" src="{{ asset('img/hero.webp') }}" alt="A quiet moment with Ashvattha Classic" style="object-position:70% center" loading="lazy">
                </div>
            </div>
        </section>

        <section class="rit-section rit-step-section">
            <div class="rit-two-column rit-reverse">
                <div>
                    <img class="rit-section-image" src="{{ asset('img/step-3.webp') }}" alt="Stirring the cup before sipping" style="object-position:55% center" loading="lazy">
                </div>
                <div>
                    <div class="rit-section-number">5</div>
                    <h2 class="rit-section-title">Step 4 — Sip</h2>
                    <div class="rit-section-text">
                        <p>Drink slowly. No rush. No distraction. Let the moment belong to you.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="rit-section">
            <div class="rit-two-column">
                <div>
                    <h2 class="rit-section-title">When to Practice</h2>
                    <ul class="rit-practice-list">
                        <li>Early morning before starting your day</li>
                        <li>Evening wind down ritual</li>
                        <li>Before meditation or journaling</li>
                        <li>During moments that require clarity and calm</li>
                    </ul>
                    <p class="rit-practice-quote">Consistency is more powerful than intensity.</p>
                </div>
                <div>
                    <img class="rit-section-image" src="{{ asset('img/bottle-spoon.webp') }}" alt="Ashvattha Classic bottle" style="object-position:center" loading="lazy">
                </div>
            </div>
        </section>

        <section class="rit-final-section">
            <h2>The Discipline of Daily Practice</h2>
            <p>Ritual is not about perfection. It is about return. Each time you pause, prepare, and sip — you are choosing presence over pace.</p>
            <p>This is not a trend. This is a practice. And practice, over time, becomes transformation.</p>
            <div class="rit-final-divider"></div>
        </section>
        <p style="text-align:center;padding:0 20px 100px"><a class="btn btn-gold" href="{{ route('products') }}">Shop Ashvattha™</a></p>
</div>
@endsection
