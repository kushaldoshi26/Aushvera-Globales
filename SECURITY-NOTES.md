# Account and payment security (P0)

## Before deploying
1. Render: set `DATABASE_URL` to a PostgreSQL database. Without it the app uses a SQLite file
   that is erased on every deploy (users, orders, two-step setup).
2. Set `SUPER_ADMIN_EMAIL` and a new `SUPER_ADMIN_PASSWORD` of 15+ characters.
3. Set `APP_URL`, `GOOGLE_REDIRECT_URI`, `FACEBOOK_REDIRECT_URI` to the address you really use.
4. Keep `APP_KEY` the same: two-step secrets are encrypted with it.
5. Back up the database. Everyone is signed out once by the upgrade.

## First admin sign-in
Scan the QR code with an authenticator app and save the 8 recovery codes.
Lost both: set `SUPER_ADMIN_RESET_MFA=true` for one deploy, then set it back to false.

## Rules now enforced
| | Customer | Admin |
|---|---|---|
| Password | 12+ | 15+ |
| Idle / total session | 30 min / 12 h | 15 min / 4 h |
| Devices at once | 3 | 1 |
| Remember me | optional, 7 days (no idle timeout) | off |
| Two-step | optional | required |
| Failed logins per minute | 5 | 3 |

## Razorpay
Off until `RAZORPAY_ENABLED=true` with `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`,
`RAZORPAY_WEBHOOK_SECRET`. Webhook URL `/api/payment/webhook`, events `payment.captured`,
`payment.failed`. Turn on auto-capture in the Razorpay dashboard. Try test keys first.
"payment_needs_refund" entries in the activity log must be refunded by hand.

## Email
Password reset, verification and security alerts need working SMTP. After testing it, set
`REQUIRE_EMAIL_VERIFICATION=true`.

## Not done yet
Cookie consent banner (no tracking cookies exist today), CAPTCHA/Turnstile, passkeys, the extra
admin roles, Security Center page, enforced (not report-only) CSP, refunds and reconciliation,
dependency vulnerability scan (`composer audit` could not reach its service here).
Sign-up still says when an email is already registered.

## Not tested
Real Google/Facebook login, real Razorpay payment, real email, the Docker image on Render.
