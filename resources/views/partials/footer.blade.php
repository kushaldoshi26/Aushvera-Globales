<footer class="footer">
    <div class="footer-top">
        <a href="{{ route('home') }}"><img src="{{ asset('img/logo.webp') }}" alt="Aushvera home" width="64" height="64"></a>
        <p class="footer-tagline">Rooted in heritage. Refined for modern ritual.</p>
        <div class="footer-divider"></div>
    </div>
    <div class="footer-columns">
        <div>
            <h3>About Aushvera</h3>
            <p>A premium Ayurvedic wellness brand honoring ancient botanical wisdom through refined, modern formulations. Each product embodies our commitment to purity, transparency, and timeless elegance.</p>
        </div>
        <div>
            <h3>Explore</h3>
            <ul class="footer-links">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('philosophy') }}">Philosophy</a></li>
                <li><a href="{{ route('products') }}">Product</a></li>
                <li><a href="{{ route('ritual') }}">Ritual</a></li>
                <li><a href="{{ route('contact') }}">Contact</a></li>
            </ul>
        </div>
        <div>
            <h3>Connect</h3>
            <ul class="footer-contact">
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span>Gurukul Rd, Gandhidham, India, 370201</span>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></svg>
                    <a href="mailto:aushveraglobalbiz1718@gmail.com">aushveraglobalbiz1718@gmail.com</a>
                </li>
            </ul>
            <div class="footer-social">
                <a href="https://www.instagram.com/theaushvera" aria-label="Instagram" rel="noopener" target="_blank">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><path d="M17.5 6.5h.01"/></svg>
                </a>
                {{-- TODO: add the Facebook page URL --}}
                <a href="#" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                </a>
                <a href="https://www.linkedin.com/in/aushvera-globalbiz-llp-322470380" aria-label="LinkedIn" rel="noopener" target="_blank">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>
                </a>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <p>© {{ date('Y') }} AUSHVERA. All rights reserved. | <a href="{{ route('terms') }}">Terms &amp; Conditions</a> | <a href="{{ route('privacy') }}">Privacy Policy</a></p>
    </div>
</footer>
