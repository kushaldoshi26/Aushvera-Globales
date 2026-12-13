@extends('layouts.admin')
@section('title', 'Events & Blogs')

@section('content')
<div class="page-bar">
    <div class="page-bar-title">Events &amp; Blogs</div>
</div>
<p class="text-muted text-sm" style="margin-bottom:14px;">
    Add your latest workshops, pop-ups, launches (Events) and wellness articles (Blogs). Published entries automatically appear on the <strong>About</strong> page.
</p>
@if(session('success'))<div class="alert alert-success" style="margin-bottom:12px;">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-error" style="margin-bottom:12px;">{{ $errors->first() }}</div>@endif

<div class="card" style="padding:20px;margin-bottom:20px;">
    <h3 style="margin-bottom:12px;">Add New Event or Blog</h3>
    <form method="post" action="{{ route('admin.posts.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="grid-2">
            <div class="admin-form-group">
                <label for="newType">Type</label>
                <select id="newType" name="type" class="admin-input">
                    <option value="event">Event</option>
                    <option value="blog">Blog</option>
                </select>
            </div>
            <div class="admin-form-group">
                <label for="newTitle">Title <span style="color:#ef4444">*</span></label>
                <input id="newTitle" name="title" class="admin-input" required maxlength="255" placeholder="e.g. Winter Botanical Workshop">
            </div>
        </div>
        <div class="grid-2">
            <div class="admin-form-group">
                <label for="newDate">Date (event date / publish date)</label>
                <input id="newDate" name="event_date" type="date" class="admin-input">
            </div>
            <div class="admin-form-group">
                <label for="newLocation">Location / Tag (optional)</label>
                <input id="newLocation" name="location" class="admin-input" maxlength="255" placeholder="e.g. Gandhidham, Gujarat or Ayurveda Journal">
            </div>
        </div>
        <div class="admin-form-group">
            <label for="newSummary">Short summary</label>
            <input id="newSummary" name="summary" class="admin-input" maxlength="500" placeholder="One-line highlight shown on the About page card">
        </div>
        <div class="admin-form-group">
            <label for="newBody">Full details / article</label>
            <textarea id="newBody" name="body" class="admin-input" rows="3" maxlength="5000" placeholder="Share event details or blog highlights..."></textarea>
        </div>
        <div class="grid-2" style="align-items:end;">
            <div class="admin-form-group">
                <label for="newImage">Cover image (optional)</label>
                <input id="newImage" name="image_file" type="file" class="admin-input" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="admin-form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_published" value="1" checked> Publish on About page
                </label>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Add Entry</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Date / Location</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                <tr>
                    <td><span class="badge" style="background:{{ $post->type === 'event' ? 'rgba(184,150,76,.18)' : 'rgba(59,130,246,.15)' }};color:{{ $post->type === 'event' ? '#8a6d1f' : '#1d4ed8' }};">{{ strtoupper($post->type) }}</span></td>
                    <td>
                        @if($post->image_src)
                            <img src="{{ $post->image_src }}" alt="" style="width:72px;height:44px;object-fit:cover;border-radius:4px;">
                        @else
                            <span class="text-muted text-sm">—</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $post->title }}</strong>
                        @if($post->summary)<div class="text-muted text-sm">{{ $post->summary }}</div>@endif
                    </td>
                    <td class="text-muted text-sm">
                        {{ $post->event_date ? $post->event_date->format('d M Y') : '—' }}
                        @if($post->location)<div>{{ $post->location }}</div>@endif
                    </td>
                    <td>
                        <span class="badge {{ $post->is_published ? 'badge-active' : 'badge-cancelled' }}">{{ $post->is_published ? 'Published' : 'Hidden' }}</span>
                    </td>
                    <td>
                        <div class="flex gap-1" style="flex-wrap:wrap;">
                            <button type="button" class="btn btn-outline btn-sm" onclick='openEditPost(@json($post))'>Edit</button>
                            <form method="post" action="{{ route('admin.posts.toggle', $post) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm">{{ $post->is_published ? 'Hide' : 'Show' }}</button>
                            </form>
                            <form method="post" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Delete this entry?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--admin-muted);">No events or blogs yet. Add your first update above!</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="editPostModal">
    <div class="modal" style="max-width:580px;">
        <div class="modal-header">
            <h3 class="modal-title">Edit Entry</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('editPostModal').classList.remove('open')">×</button>
        </div>
        <form id="editPostForm" method="post" enctype="multipart/form-data">
            @csrf @method('PATCH')
            <div class="modal-body">
                <div class="grid-2">
                    <div class="admin-form-group"><label for="epType">Type</label><select id="epType" name="type" class="admin-input"><option value="event">Event</option><option value="blog">Blog</option></select></div>
                    <div class="admin-form-group"><label for="epTitle">Title</label><input id="epTitle" name="title" class="admin-input" required maxlength="255"></div>
                </div>
                <div class="grid-2">
                    <div class="admin-form-group"><label for="epDate">Date</label><input id="epDate" name="event_date" type="date" class="admin-input"></div>
                    <div class="admin-form-group"><label for="epLocation">Location / Tag</label><input id="epLocation" name="location" class="admin-input" maxlength="255"></div>
                </div>
                <div class="admin-form-group"><label for="epSummary">Short summary</label><input id="epSummary" name="summary" class="admin-input" maxlength="500"></div>
                <div class="admin-form-group"><label for="epBody">Full details / article</label><textarea id="epBody" name="body" class="admin-input" rows="4" maxlength="5000"></textarea></div>
                <div class="admin-form-group">
                    <label for="epImage">Replace image (optional)</label>
                    <input id="epImage" name="image_file" type="file" class="admin-input" accept="image/jpeg,image/png,image/webp">
                    <label style="display:flex;align-items:center;gap:6px;margin-top:6px;cursor:pointer;"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
                </div>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;"><input type="checkbox" id="epPub" name="is_published" value="1"> Published on About page</label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('editPostModal').classList.remove('open')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditPost(p) {
    const form = document.getElementById('editPostForm');
    form.action = `/admin/posts/${p.id}`;
    document.getElementById('epType').value = p.type || 'blog';
    document.getElementById('epTitle').value = p.title || '';
    document.getElementById('epDate').value = p.event_date ? String(p.event_date).slice(0, 10) : '';
    document.getElementById('epLocation').value = p.location || '';
    document.getElementById('epSummary').value = p.summary || '';
    document.getElementById('epBody').value = p.body || '';
    document.getElementById('epPub').checked = !!p.is_published;
    document.getElementById('editPostModal').classList.add('open');
}
</script>
@endpush
