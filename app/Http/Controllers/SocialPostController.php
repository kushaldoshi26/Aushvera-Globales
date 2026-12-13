<?php

namespace App\Http\Controllers;

use App\Models\AiCampaign;
use Illuminate\Http\Request;

/**
 * Queue of Facebook / Instagram post drafts. Nothing here publishes: a post moves
 * draft -> approved by an admin, and an admin marks it "posted" after posting it by hand.
 */
class SocialPostController extends Controller
{
    private const PLATFORMS = ['facebook', 'instagram'];

    public function index()
    {
        $posts = AiCampaign::whereIn('platform', self::PLATFORMS)->orderByDesc('id')->limit(100)->get();

        return view('admin.social', ['posts' => $posts]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'platform' => 'required|in:facebook,instagram',
            'title' => 'required|string|max:120',
            'content' => 'required|string|max:2200',
            'scheduled_at' => 'nullable|date|after:now',
        ]);
        AiCampaign::create($data + ['status' => 'draft']);

        return back()->with('success', 'Draft saved. It is not posted anywhere.');
    }

    public function update(Request $request, AiCampaign $post)
    {
        abort_unless(in_array($post->platform, self::PLATFORMS, true), 404);
        $to = $request->validate(['status' => 'required|in:approved,rejected,posted,draft'])['status'];
        $allowed = ['draft' => ['approved', 'rejected'], 'approved' => ['posted', 'draft', 'rejected'], 'rejected' => ['draft'], 'posted' => []];
        if (!in_array($to, $allowed[$post->status] ?? [], true)) {
            return back()->withErrors(['status' => "A {$post->status} post cannot become {$to}."]);
        }
        $post->update(['status' => $to]);

        return back()->with('success', 'Status changed to '.$to.'.');
    }

    public function destroy(AiCampaign $post)
    {
        abort_unless(in_array($post->platform, self::PLATFORMS, true) && $post->status !== 'posted', 404);
        $post->delete();

        return back()->with('success', 'Draft deleted.');
    }
}
