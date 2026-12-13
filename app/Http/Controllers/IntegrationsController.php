<?php

namespace App\Http\Controllers;

use App\Services\Assistant;

class IntegrationsController extends Controller
{
    public function index(Assistant $assistant)
    {
        $isSet = fn (?string $v) => filled($v) && !str_starts_with(trim((string) $v), 'your-');

        $googleOk = $isSet(config('services.google.client_id')) && $isSet(config('services.google.client_secret'));
        $fbOk = $isSet(config('services.facebook.client_id')) && $isSet(config('services.facebook.client_secret'));
        $geminiOk = $isSet(config('services.assistant.gemini_key'));
        $claudeOk = (bool) config('services.assistant.enabled') && $isSet(config('services.assistant.key'));
        $razorpayOk = (bool) config('services.razorpay.enabled') && $isSet(config('services.razorpay.key')) && $isSet(config('services.razorpay.secret'));
        $smtpOk = config('mail.default') === 'smtp' && $isSet(config('mail.mailers.smtp.username'));
        $gaOk = $isSet(config('services.analytics.google_id'));

        $cards = [
            [
                'category' => 'Social & Sign-In',
                'name' => 'Google OAuth Login',
                'desc' => 'One-click Sign In with Google for customers and team members.',
                'connected' => $googleOk,
                'badge' => $googleOk ? 'Connected' : 'Setup Needed',
                'env' => ['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'GOOGLE_REDIRECT_URI'],
                'note' => 'Redirect URI: '.config('services.google.redirect'),
                'action_label' => 'Google Cloud Console',
                'action_url' => 'https://console.cloud.google.com/apis/credentials',
                'external' => true,
            ],
            [
                'category' => 'Social & Sign-In',
                'name' => 'Facebook Login (OAuth)',
                'desc' => 'Allow customers to sign in using their Facebook account.',
                'connected' => $fbOk,
                'badge' => $fbOk ? 'Connected' : 'Not Connected',
                'env' => ['FACEBOOK_CLIENT_ID', 'FACEBOOK_CLIENT_SECRET', 'FACEBOOK_REDIRECT_URI'],
                'note' => 'Redirect URI: '.config('services.facebook.redirect'),
                'action_label' => 'Meta Developers',
                'action_url' => 'https://developers.facebook.com/apps/',
                'external' => true,
            ],
            [
                'category' => 'Social & Sign-In',
                'name' => 'Instagram & Facebook Insights (Meta Graph API)',
                'desc' => 'Connect your Instagram Business & Facebook Page via official Meta OAuth for live reach, likes, and campaign insights. Passwords are never stored.',
                'connected' => false,
                'badge' => 'Draft Mode Active',
                'env' => ['META_APP_ID', 'META_APP_SECRET'],
                'note' => 'Today: prepare captions & approvals inside Social posts, then publish manually. Add Meta Graph API approval when ready for live analytics.',
                'action_label' => 'Open Social Posts',
                'action_url' => route('admin.social'),
                'external' => false,
            ],
            [
                'category' => 'Social & Sign-In',
                'name' => 'WhatsApp Business Cloud API',
                'desc' => 'Send automated order confirmations, shipping updates, and customer support alerts via official Meta WhatsApp Business API.',
                'connected' => false,
                'badge' => 'Roadmap',
                'env' => ['WHATSAPP_PHONE_NUMBER_ID', 'WHATSAPP_ACCESS_TOKEN'],
                'note' => 'Requires a verified Meta Business account & approved message templates.',
                'action_label' => 'Meta WhatsApp Setup',
                'action_url' => 'https://developers.facebook.com/docs/whatsapp/cloud-api/get-started',
                'external' => true,
            ],
            [
                'category' => 'AI Assistants',
                'name' => 'Google Gemini AI (Free Tier)',
                'desc' => 'Powers the Ask AUSHVERA shop chat and Admin AI Studio copywriting & store insights on a free quota.',
                'connected' => $geminiOk,
                'badge' => $geminiOk ? 'Connected' : 'Fallback Active',
                'env' => ['GEMINI_API_KEY', 'GEMINI_MODEL'],
                'note' => 'Active engine: '.strtoupper($assistant->provider()),
                'action_label' => 'Open AI Studio',
                'action_url' => route('admin.ai'),
                'external' => false,
            ],
            [
                'category' => 'AI Assistants',
                'name' => 'Anthropic Claude AI',
                'desc' => 'Optional premium AI engine for high-quality customer support and refined marketing copy.',
                'connected' => $claudeOk,
                'badge' => $claudeOk ? 'Connected' : 'Optional',
                'env' => ['AI_ENABLED', 'ANTHROPIC_API_KEY', 'AI_MODEL'],
                'note' => 'Set AI_ENABLED=true alongside your Anthropic API key.',
                'action_label' => 'Open AI Studio',
                'action_url' => route('admin.ai'),
                'external' => false,
            ],
            [
                'category' => 'Payments, Mail & Analytics',
                'name' => 'Razorpay Online Payments',
                'desc' => 'Accept UPI, cards, and netbanking alongside Cash on Delivery.',
                'connected' => $razorpayOk,
                'badge' => $razorpayOk ? 'Connected' : 'COD Only',
                'env' => ['RAZORPAY_ENABLED', 'RAZORPAY_KEY_ID', 'RAZORPAY_KEY_SECRET', 'RAZORPAY_WEBHOOK_SECRET'],
                'note' => 'Webhook URL: '.url('/api/payment/webhook'),
                'action_label' => 'Razorpay Dashboard',
                'action_url' => 'https://dashboard.razorpay.com/',
                'external' => true,
            ],
            [
                'category' => 'Payments, Mail & Analytics',
                'name' => 'SMTP Email Delivery',
                'desc' => 'Send password resets, verification links, security alerts, and order confirmations.',
                'connected' => $smtpOk,
                'badge' => $smtpOk ? 'Connected' : 'Log Mode',
                'env' => ['MAIL_MAILER', 'MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD'],
                'note' => 'Currently using mailer: '.config('mail.default'),
                'action_label' => 'Open Emails',
                'action_url' => route('admin.emails'),
                'external' => false,
            ],
            [
                'category' => 'Payments, Mail & Analytics',
                'name' => 'Google Analytics (GA4)',
                'desc' => 'Track storefront visits, popular products, and conversion trends.',
                'connected' => $gaOk,
                'badge' => $gaOk ? 'Connected' : 'Not Connected',
                'env' => ['GOOGLE_ANALYTICS_ID'],
                'note' => 'Add your Measurement ID (e.g. G-XXXXXXXXXX) in Render Environment.',
                'action_label' => 'Analytics Console',
                'action_url' => 'https://analytics.google.com/',
                'external' => true,
            ],
        ];

        $connectedCount = collect($cards)->where('connected', true)->count();

        return view('admin.integrations', compact('cards', 'connectedCount'));
    }
}
