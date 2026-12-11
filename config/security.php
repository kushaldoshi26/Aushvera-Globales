<?php

return [
    'customer' => [
        'password_min' => 12,
        'idle_minutes' => (int) env('CUSTOMER_SESSION_IDLE_MINUTES', 30),
        'absolute_minutes' => (int) env('CUSTOMER_SESSION_ABSOLUTE_MINUTES', 720),
        'max_sessions' => (int) env('CUSTOMER_MAX_SESSIONS', 3),
        'remember_days' => (int) env('CUSTOMER_REMEMBER_DAYS', 7),
        'login_attempts_per_minute' => 5,
    ],
    'admin' => [
        'password_min' => 15,
        'idle_minutes' => (int) env('ADMIN_SESSION_IDLE_MINUTES', 15),
        'absolute_minutes' => (int) env('ADMIN_SESSION_ABSOLUTE_MINUTES', 240),
        'max_sessions' => (int) env('ADMIN_MAX_SESSIONS', 1),
        // Can only be switched off when APP_ENV=local (your own computer). On a live server it is always on.
        'mfa_required' => env('APP_ENV') === 'local' ? (bool) env('ADMIN_MFA_REQUIRED', true) : true,
        'login_attempts_per_minute' => 3,
    ],
    // Minutes a password confirmation stays valid for sensitive admin actions.
    'confirm_minutes' => 15,
    // Turn on only after real email delivery (SMTP) works, or nobody can verify.
    'require_verified_email' => (bool) env('REQUIRE_EMAIL_VERIFICATION', false),
];
