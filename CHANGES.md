# Changes in this build

Fixed
1. Stored XSS: admin dashboard / coupons / categories / subscriptions / emails / login-history now escape every value put into innerHTML (global `esc()` in layouts/admin.blade.php; inline onclick values use `esc(JSON.stringify(...))`).
2. Coupons: update validated (bad `type` -> 422), percentage capped at 100 (also clamped in OrderService for old rows), toggle works without a body (flips state).
3. Inactive products are hidden from /api/products and /api/products/{id}. Admin reads hidden products via GET /api/admin/products/{id}.
4. /api/admin/admins create/update now set `role` + `admin_level` (was NULL = read-only staff).
5. sales-report works on MySQL, Postgres and SQLite for day/week/month/year.
7. Dashboard "new users" chart uses real per-month counts; admin Products page has Status column + "Active" checkbox.

New
- Home banner carousel (auto-rotates per banner `rotation_time`, pauses on hover/focus, dots, respects reduced-motion). No live banner -> classic hero.
- Admin > Banners page (+ sidebar link): add/edit/toggle/delete, image stored in DB (`media`), start/end dates (entered in browser local time, stored as UTC), link restricted to /path or http(s).
- Public GET /api/banners returns only active banners inside their date range.
- tests/Feature/BugFixTest.php covers all of the above. (Run: php artisan test)

Not changed: customer subscriptions (bug 6) left as is, awaiting a decision.

Design
- Nav: links get a gold underline that slides in from the centre + gold text and a small lift on hover; logo turns slightly and icons lift on hover (public/css/store.css).
- About page: full-width banner (box-botanicals.webp) with text on a cream fade, like the reference (.page-hero).

Home + Ritual redesign
- Home order: banner/hero > Honoring Heritage (with "How to use" card) > Philosophy (dark) > Purity & Sourcing > Our Wellness Collection > Ashvattha Classic > Your Daily Ritual > footer.
- Ritual page: numbered sections (Why Ritual Matters, Steps 1-4), text left / image right, using the brand's own photos instead of stock images.

## Design restoration and admin content (December 2026)
- About, Philosophy, Ritual, Contact, Home typography/sections, Shop/Cart headings, Terms and the account sidebar follow the original site again. Navbar and home banner were not touched.
- Banners: optional mobile image, subtitle, description and button text (shown on the banner only when filled in), preview, last 10 versions with restore, images cleaned up when nothing uses them.
- Admin → Home sections: heading, text, button, image (showcase) and visibility for six home sections; empty fields fall back to the original text (config/home_sections.php).

## Assistants (off by default)
- Shop chat widget (POST /api/assistant, 12 requests/min): answers from the public catalogue and store rules only; no access to orders or accounts; no medical advice. Without a key it falls back to a plain catalogue lookup.
- Admin → Home sections → "AI draft helper": returns banner/product/email drafts to copy. Nothing is saved, published or sent.
- Enable with AI_ENABLED=true and ANTHROPIC_API_KEY (AI_MODEL optional).
- `app:run-campaigns` no longer marks anything "sent"; it only lists approved, due campaigns.

## Social posts (draft and approve only)
- Admin → Social posts: write Facebook/Instagram captions, approve them, then post by hand and mark as posted. No Meta token is stored and nothing is sent automatically (a test asserts no outgoing HTTP). Managers and super admins only.
