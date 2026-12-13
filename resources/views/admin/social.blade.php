@extends('layouts.admin')
@section('title', 'Social posts')

@section('content')
<div class="page-bar"><div class="page-bar-title">Facebook &amp; Instagram posts</div></div>
<p class="text-muted text-sm" style="margin-bottom:12px;">Write a draft, approve it, then post it yourself on the platform and mark it posted. Nothing is published automatically.</p>
@if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif

<div class="card" style="padding:20px;margin-bottom:16px;">
    <form method="post" action="{{ route('admin.social.store') }}">
        @csrf
        <div class="grid-2">
            <div class="admin-form-group"><label>Platform</label><select name="platform" class="admin-input"><option value="instagram">Instagram</option><option value="facebook">Facebook</option></select></div>
            <div class="admin-form-group"><label>Title (for you)</label><input name="title" class="admin-input" maxlength="120" required></div>
        </div>
        <div class="admin-form-group"><label>Caption</label><textarea name="content" class="admin-input" rows="4" maxlength="2200" required></textarea></div>
        <div class="admin-form-group"><label>Planned date (optional)</label><input type="datetime-local" name="scheduled_at" class="admin-input"></div>
        <button class="btn btn-primary" type="submit">Save draft</button>
    </form>
</div>

@forelse($posts as $p)
    <div class="card" style="padding:16px;margin-bottom:10px;">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <strong>{{ $p->title }} <span class="text-muted">· {{ ucfirst($p->platform) }}</span></strong>
            <span class="badge badge-{{ $p->status === 'posted' ? 'delivered' : ($p->status === 'approved' ? 'processing' : 'pending') }}">{{ ucfirst($p->status) }}</span>
        </div>
        <p style="white-space:pre-wrap;margin:8px 0">{{ $p->content }}</p>
        @if($p->scheduled_at)<div class="text-muted text-sm">Planned: {{ \Illuminate\Support\Carbon::parse($p->scheduled_at)->format('d M Y H:i') }}</div>@endif
        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;">
            @foreach(['draft' => ['approved' => 'Approve', 'rejected' => 'Reject'], 'approved' => ['posted' => 'Mark as posted', 'draft' => 'Back to draft'], 'rejected' => ['draft' => 'Reopen'], 'posted' => []][$p->status] ?? [] as $to => $label)
                <form method="post" action="{{ route('admin.social.update', $p) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $to }}"><button class="btn btn-outline btn-sm">{{ $label }}</button></form>
            @endforeach
            @if($p->status !== 'posted')
                <form method="post" action="{{ route('admin.social.destroy', $p) }}" onsubmit="return confirm('Delete this draft?')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm">Delete</button></form>
            @endif
        </div>
    </div>
@empty
    <p class="text-muted">No drafts yet.</p>
@endforelse
@endsection
