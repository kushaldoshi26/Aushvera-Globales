<?php

namespace App\Support;

use App\Mail\SecurityAlertMail;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;

class Security
{
    public static function passwordRules(bool $admin = false, bool $confirmed = true): array
    {
        $rule = Password::min(config($admin ? 'security.admin.password_min' : 'security.customer.password_min'));
        // Checks the breached-password list (only a hash prefix leaves the server).
        if (app()->isProduction()) {
            $rule->uncompromised();
        }

        return ['required', 'string', ...($confirmed ? ['confirmed'] : []), $rule, function ($attribute, $value, $fail) {
            // bcrypt silently ignores everything after 72 bytes.
            if (strlen((string) $value) > 72) {
                $fail('The password may not be longer than 72 characters.');
            }
        }];
    }

    /** Write to the audit trail. Never pass passwords, codes or tokens in here. */
    public static function record(string $action, string $description, ?User $user = null, array $details = []): void
    {
        try {
            ActivityLog::create([
                'user_id' => $user?->id ?? auth()->id(),
                'action' => $action,
                'description' => $description,
                'properties' => $details ?: null,
                'ip_address' => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 250),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Audit log failed: ' . $e->getMessage());
        }
    }

    public static function notify(User $user, string $what): void
    {
        try {
            Mail::to($user->email)->send(new SecurityAlertMail($what));
        } catch (\Throwable $e) {
            Log::warning('Security email failed: ' . $e->getMessage());
        }
    }
}
