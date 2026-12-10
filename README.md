# AUSHVERA

Laravel 12 store for Aushvera botanical wellness products.

## Run locally

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

To get an admin account, set `SUPER_ADMIN_EMAIL` and `SUPER_ADMIN_PASSWORD` in `.env`,
then run `php artisan db:seed --class=SuperAdminSeeder`. Admin panel: `/admin`.

## Deploy (Render)

Set these environment variables in the Render dashboard:

| Variable | Why |
|---|---|
| `DATABASE_URL` | PostgreSQL. Without it data is lost on every restart. |
| `SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_PASSWORD` | Owner login |
| `MAIL_*` | Contact form and password reset emails |
| `RAZORPAY_KEY`, `RAZORPAY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` | Online payment (otherwise cash on delivery only) |
| `GOOGLE_*`, `FACEBOOK_*` | Social sign-in (optional) |

## Where things are

- Pages: `resources/views/frontend`, `resources/views/auth`
- Styles / script: `public/css/store.css`, `public/js/store.js`
- Images: `public/img` (originals in `public/assets/img`)
- Shop logic: `app/Http/Controllers/Store`, `app/Services/OrderService.php`

## Tests

`php artisan test`
