<?php

namespace App\Http\Controllers;

use App\Mail\PromotionalMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EmailController extends Controller
{
    // ── Admin: Send Promotional Email ─────────────────────────────────────────

    public function sendPromoEmail(Request $request)
    {
        $request->validate([
            'target'      => 'required|in:all,subscribers,specific',
            'subject'     => 'required|string|max:200',
            'headline'    => 'required|string|max:200',
            'body'        => 'required|string',
            'coupon_code' => 'nullable|string',
            'discount'    => 'nullable|numeric',
            'cta_text'    => 'nullable|string',
            'cta_url'     => 'nullable|url',
            'emails'      => 'nullable|array', // for specific target
            'emails.*'    => 'nullable|email',
        ]);

        $data = [
            'subject'     => $request->subject,
            'headline'    => $request->headline,
            'body'        => $request->body,
            'coupon_code' => $request->coupon_code,
            'discount'    => $request->discount,
            'cta_text'    => $request->cta_text ?? 'Shop Now',
            'cta_url'     => $request->cta_url ?? config('app.url') . '/products',
        ];

        // Get recipients
        $query = User::where('role', 'user')->where('is_active', true);

        if ($request->target === 'subscribers') {
            $query->whereHas('subscriptions', fn($q) => $q->where('status', 'active'));
        } elseif ($request->target === 'specific' && $request->emails) {
            $query->whereIn('email', $request->emails);
        }

        $users = $query->select('id', 'email', 'name')->get();

        if ($users->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No recipients found.'], 404);
        }

        $sent = 0;
        $failed = 0;

        foreach ($users as $user) {
            try {
                Mail::to($user->email)->send(new PromotionalMail($data));
                $sent++;
            } catch (\Exception $e) {
                $failed++;
                \Log::error("Promo email failed for {$user->email}: " . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Email campaign sent! {$sent} delivered, {$failed} failed.",
            'sent'    => $sent,
            'failed'  => $failed,
        ]);
    }
}
