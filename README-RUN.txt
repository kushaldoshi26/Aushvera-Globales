AUSHVERA - ready to run (PHP 8.2+ needed, with pdo_sqlite)

1. Extract this zip into a NEW empty folder (not over an old copy).
2. Double-click START-WINDOWS.bat  (Mac/Linux: ./START-MAC-LINUX.sh)
3. Open http://127.0.0.1:8000  and press Ctrl+Shift+R.

Included: vendor folder, a .env for local use, and a database with sample products.
Admin login: open .env, fill SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD (15+ characters),
then run:  php artisan db:seed --force
The first admin login asks you to set up an authenticator app.

For Render: do NOT upload .env or database.sqlite. Use render.yaml / the env vars in SECURITY-NOTES.md.

ADMIN (local): the super admin account kushaldoshi26@gmail.com is already created in this copy.
.env has ADMIN_MFA_REQUIRED=false, so no authenticator app is needed on your own computer (only works when APP_ENV=local).
Login at http://127.0.0.1:8000/login , then open http://127.0.0.1:8000/admin
Create other admins: Admin -> Users (roles: admin, manager, staff). Give them 15+ character passwords.
NEVER upload this .env or database.sqlite to Render/GitHub. On Render the authenticator app is always required.
