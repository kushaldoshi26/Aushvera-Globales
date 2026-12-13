@extends('layouts.admin')
@section('title', 'Home sections')

@section('content')
<div class="page-bar"><div class="page-bar-title">Home page sections</div></div>
<p class="text-muted text-sm" style="margin-bottom:12px;">Change the heading, text, button and image of each section, or hide it. The banner at the top is managed under Banners. Empty fields show the original text.</p>
@if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif

<div class="card" style="margin-bottom:16px;padding:20px;">
    <strong>AI draft helper</strong>
    <p class="text-muted text-sm" style="margin:4px 0 10px;">Describe what you need; you get a draft to copy and edit. Nothing is saved, published or sent.</p>
    <div class="grid-2">
        <div class="admin-form-group"><label>Draft type</label><select id="aiTask" class="admin-input"><option value="banner">Banner text</option><option value="product">Product description</option><option value="instagram">Instagram caption</option><option value="blog">Blog post</option><option value="event">Event announcement</option><option value="email">Customer email</option></select></div>
        <div class="admin-form-group"><label>What is it about?</label><input id="aiInput" class="admin-input" maxlength="1500" placeholder="e.g. winter ritual offer for Ashvattha Classic"></div>
    </div>
    <button type="button" class="btn btn-outline" id="aiGo">Write draft</button>
    <pre id="aiOut" style="white-space:pre-wrap;margin-top:10px;display:none;background:#f8f6f1;padding:12px;border-radius:6px"></pre>
</div>
<script>
document.getElementById('aiGo').addEventListener('click', async () => {
    const out = document.getElementById('aiOut'); out.style.display = ''; out.textContent = 'Writing…';
    const res = await fetch('/api/admin/assistant/draft', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ task: aiTask.value, input: aiInput.value }) });
    const json = await res.json().catch(() => ({}));
    out.textContent = res.ok ? (json.draft + (json.note ? '\n\n— ' + json.note : '')) : (json.message || 'Could not write a draft.');
});
</script>

@foreach($sections as $s)
    @php($row = $s['row'])
    <div class="card" style="margin-bottom:16px;padding:20px;">
        <form method="post" action="{{ route('admin.sections.update', $s['key']) }}" enctype="multipart/form-data">
            @csrf
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <strong>{{ $s['label'] }}</strong>
                <label style="display:flex;gap:8px;align-items:center;cursor:pointer;"><input type="checkbox" name="is_visible" value="1" @checked($row ? $row->is_visible : true)> Shown on home page</label>
            </div>
            <div class="admin-form-group"><label>Heading</label><input class="admin-input" name="title" maxlength="255" value="{{ old('title', $row?->title) }}" placeholder="{{ $s['title'] }}"></div>
            @if($s['description'] !== null || $s['key'] === 'heritage')
                <div class="admin-form-group"><label>Text (one paragraph per line)</label><textarea class="admin-input" name="description" rows="{{ $s['key'] === 'heritage' ? 5 : 2 }}" maxlength="2000" placeholder="{{ $s['description'] }}">{{ old('description', $row?->description) }}</textarea></div>
            @endif
            @if($s['link_text'])
                <div class="grid-2">
                    <div class="admin-form-group"><label>Button text</label><input class="admin-input" name="link_text" maxlength="60" value="{{ old('link_text', $row?->link_text) }}" placeholder="{{ $s['link_text'] }}"></div>
                    <div class="admin-form-group"><label>Button link</label><input class="admin-input" name="link_url" maxlength="2048" value="{{ old('link_url', $row?->link_url) }}" placeholder="{{ $s['link_url'] }}"></div>
                </div>
            @endif
            @if($s['image'])
                <div class="admin-form-group"><label>Image</label>
                    <input type="file" class="admin-input" name="image_file" accept="image/jpeg,image/png,image/webp">
                    @if($row?->image_url)<img src="{{ asset(ltrim($row->image_url, '/')) }}" alt="" style="margin-top:8px;max-height:90px;border-radius:6px"><label style="display:block;margin-top:6px;"><input type="checkbox" name="reset_image" value="1"> Go back to the original image</label>@endif
                </div>
            @endif
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
        @if($row)
            <form method="post" action="{{ route('admin.sections.reset', $s['key']) }}" style="margin-top:8px" onsubmit="return confirm('Go back to the original text for this section?')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit">Restore original</button></form>
        @endif
    </div>
@endforeach
@endsection
