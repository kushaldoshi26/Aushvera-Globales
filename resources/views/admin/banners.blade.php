@extends('layouts.admin')
@section('title', 'Banners')

@section('content')
<div class="page-bar">
    <div class="page-bar-title">Banners</div>
    <div class="search-bar">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="bannerSearch" placeholder="Search banners..." oninput="filterTable(this.value)">
    </div>
    <button class="btn btn-primary" onclick="openAddModal()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Banner
    </button>
</div>

<p class="text-muted text-sm" style="margin-bottom:12px;">
    Active banners inside their date range rotate on the home page. With no live banner the classic hero is shown.
</p>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Seconds</th>
                    <th>Schedule</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="bannersTable">
                <tr><td colspan="7" style="text-align:center; padding:2rem; color:var(--admin-muted);">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="previewModal">
    <div class="modal" style="max-width:980px;">
        <div class="modal-header"><h3 class="modal-title">Preview</h3><button class="modal-close" onclick="document.getElementById('previewModal').classList.remove('open')">×</button></div>
        <div class="modal-body">
            <div class="text-muted text-sm">Desktop</div>
            <div id="pvDesktop" style="position:relative;aspect-ratio:16/6;background:#0B1C2D;overflow:hidden;border-radius:6px;"></div>
            <div class="text-muted text-sm" style="margin-top:12px;">Mobile</div>
            <div id="pvMobile" style="position:relative;aspect-ratio:4/3;width:min(100%,360px);background:#0B1C2D;overflow:hidden;border-radius:6px;"></div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="bannerModal">
    <div class="modal" style="max-width:560px;">
        <div class="modal-header">
            <h3 class="modal-title" id="bannerModalTitle">Add Banner</h3>
            <button class="modal-close" onclick="closeModal()">×</button>
        </div>
        <form id="bannerForm">
            <input type="hidden" id="editBannerId">
            <div class="modal-body">
                <div class="admin-form-group">
                    <label>Title <span style="color:#ef4444">*</span></label>
                    <input type="text" id="bTitle" class="admin-input" required maxlength="255" placeholder="e.g. Festival sale">
                </div>
                <div class="admin-form-group">
                    <label>Image <span style="color:#ef4444" id="imgRequired">*</span></label>
                    <input type="file" id="bImage" class="admin-input" accept="image/jpeg,image/png,image/webp,image/gif">
                    <img id="bPreview" alt="" style="display:none;margin-top:8px;max-height:110px;border-radius:6px;border:1px solid var(--admin-border, #e5e7eb);">
                    <div class="text-muted text-sm" style="margin-top:4px;">Wide image, about 1920×720. Stored in the database.</div>
                </div>
                <div class="admin-form-group">
                    <label>Mobile image (optional)</label>
                    <input type="file" id="bMobile" class="admin-input" accept="image/jpeg,image/png,image/webp,image/gif">
                    <img id="bMobilePreview" alt="" style="display:none;margin-top:8px;max-height:110px;border-radius:6px;border:1px solid var(--admin-border, #e5e7eb);">
                    <label id="bMobileRemoveWrap" style="display:none;margin-top:6px;cursor:pointer;"><input type="checkbox" id="bMobileRemove"> Remove mobile image (use the main image on phones)</label>
                    <div class="text-muted text-sm" style="margin-top:4px;">Shown on screens up to 600px wide. About 1200×900.</div>
                </div>
                <div class="admin-form-group">
                    <label>Subtitle (optional)</label>
                    <input type="text" id="bSubtitle" class="admin-input" maxlength="255">
                </div>
                <div class="admin-form-group">
                    <label>Description (optional)</label>
                    <textarea id="bDescription" class="admin-input" rows="2" maxlength="1000"></textarea>
                </div>
                <div class="admin-form-group">
                    <label>Button text (optional, needs a link)</label>
                    <input type="text" id="bButton" class="admin-input" maxlength="60" placeholder="Shop now">
                    <div class="text-muted text-sm" style="margin-top:4px;">Subtitle, description and button appear on top of the image only when filled in. Leave all empty to show the image alone.</div>
                </div>
                <div class="admin-form-group">
                    <label>Link (optional)</label>
                    <input type="text" id="bLink" class="admin-input" maxlength="2048" placeholder="/products or https://...">
                </div>
                <div class="grid-2">
                    <div class="admin-form-group">
                        <label>Show for (seconds)</label>
                        <input type="number" id="bSeconds" class="admin-input" min="2" max="60" value="5">
                    </div>
                    <div class="admin-form-group">
                        <label>Display order</label>
                        <input type="number" id="bOrder" class="admin-input" min="0" value="0">
                    </div>
                </div>
                <div class="grid-2">
                    <div class="admin-form-group">
                        <label>Start (optional)</label>
                        <input type="datetime-local" id="bStart" class="admin-input">
                    </div>
                    <div class="admin-form-group">
                        <label>End (optional)</label>
                        <input type="datetime-local" id="bEnd" class="admin-input">
                    </div>
                </div>
                <div class="text-muted text-sm" style="margin-bottom:10px;">Dates use your browser's local time zone.</div>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" id="bActive" checked> Active
                </label>
                <div id="bVersions" style="display:none;margin-top:16px;">
                    <label>Previous versions</label>
                    <div id="bVersionList" class="text-sm"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="button" class="btn btn-outline" onclick="previewBanner()">Preview</button>
                <button type="submit" class="btn btn-primary" id="bannerSaveBtn">Save Banner</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
let banners = [];

function adminHeaders(contentType = false) {
    const token = localStorage.getItem('admin_token') || localStorage.getItem('auth_token') || '';
    const h = { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF };
    if (token && token !== 'session_auth') h['Authorization'] = 'Bearer ' + token;
    if (contentType) h['Content-Type'] = 'application/json';
    return h;
}

function fmtDate(v) {
    return v ? new Date(v).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' }) : null;
}

// UTC timestamp from the API -> value for <input type="datetime-local"> in local time.
function toLocalInput(v) {
    if (!v) return '';
    const d = new Date(v);
    const p = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
}

// Local datetime-local value -> UTC ISO string for the API.
function fromLocalInput(v) {
    return v ? new Date(v).toISOString() : '';
}

// 'live' | 'scheduled' | 'expired' | 'off'
function stateOf(b) {
    if (!b.is_active) return 'off';
    const now = Date.now();
    if (b.start_date && new Date(b.start_date).getTime() > now) return 'scheduled';
    if (b.end_date && new Date(b.end_date).getTime() < now) return 'expired';
    return 'live';
}

const STATE_LABEL = { live: 'Live', scheduled: 'Scheduled', expired: 'Expired', off: 'Inactive' };

async function loadBanners() {
    const tbody = document.getElementById('bannersTable');
    try {
        const res = await fetch('/api/admin/banners', { headers: adminHeaders() });
        const json = await res.json();
        if (!res.ok) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:2rem;color:#ef4444;">Error: ${esc(json.message || 'Failed to load')}</td></tr>`;
            return;
        }
        banners = json.data || [];
        if (!banners.length) {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:2rem; color:var(--admin-muted);">No banners yet. Add your first banner!</td></tr>';
            return;
        }
        tbody.innerHTML = banners.map(b => {
            const state = stateOf(b);
            const start = fmtDate(b.start_date), end = fmtDate(b.end_date);
            const schedule = (start || end) ? `${esc(start || 'Any time')} → ${esc(end || 'No end')}` : '<em>Always</em>';
            return `
            <tr class="bn-row" data-title="${esc((b.title || '').toLowerCase())}">
                <td class="text-muted text-sm">${Number(b.display_order) || 0}</td>
                <td><img src="${esc(b.image_src)}" alt="" style="width:96px;height:36px;object-fit:cover;border-radius:4px;"></td>
                <td><strong>${esc(b.title)}</strong>${b.link_url ? `<div class="text-muted text-sm">${esc(b.link_url)}</div>` : ''}</td>
                <td class="text-muted">${Number(b.rotation_time) || 5}s</td>
                <td class="text-muted text-sm">${schedule}</td>
                <td><span class="badge badge-${state === 'live' ? 'active' : 'cancelled'}">${STATE_LABEL[state]}</span></td>
                <td>
                    <div class="flex gap-1">
                        <button class="btn btn-outline btn-sm" onclick="editBanner(${Number(b.id)})">Edit</button>
                        <button class="btn btn-outline btn-sm" onclick="toggleBanner(${Number(b.id)})">${b.is_active ? 'Deactivate' : 'Activate'}</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteBanner(${Number(b.id)})">Delete</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
    } catch (err) {
        console.error('Error loading banners:', err);
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:2rem;color:#ef4444;">Error loading banners</td></tr>';
    }
}

function filterTable(q) {
    document.querySelectorAll('.bn-row').forEach(r => {
        r.style.display = r.dataset.title.includes(q.toLowerCase()) ? '' : 'none';
    });
}

function setPreview(src) {
    const img = document.getElementById('bPreview');
    if (src) { img.src = src; img.style.display = ''; } else { img.removeAttribute('src'); img.style.display = 'none'; }
}

function openAddModal() {
    document.getElementById('bannerModalTitle').textContent = 'Add Banner';
    document.getElementById('bannerForm').reset();
    document.getElementById('editBannerId').value = '';
    document.getElementById('bActive').checked = true;
    document.getElementById('imgRequired').style.display = '';
    setPreview('');
    setMobilePreview('');
    document.getElementById('bVersions').style.display = 'none';
    document.getElementById('bannerModal').classList.add('open');
}

function setMobilePreview(src) {
    const img = document.getElementById('bMobilePreview');
    if (src) { img.src = src; img.style.display = ''; } else { img.removeAttribute('src'); img.style.display = 'none'; }
    document.getElementById('bMobileRemoveWrap').style.display = src && document.getElementById('editBannerId').value ? '' : 'none';
}

function previewBanner() {
    const main = document.getElementById('bPreview').getAttribute('src') || '';
    const mob = document.getElementById('bMobilePreview').getAttribute('src') || main;
    const removed = document.getElementById('bMobileRemove').checked;
    const text = () => {
        const sub = document.getElementById('bSubtitle').value, desc = document.getElementById('bDescription').value;
        const btn = document.getElementById('bButton').value, link = document.getElementById('bLink').value;
        if (!sub && !desc && !(btn && link)) return '';
        return `<div style="position:absolute;left:6%;bottom:14%;max-width:80%;color:#fff;text-shadow:0 2px 12px rgba(0,0,0,.6);">${sub ? `<div style="font-size:.7rem;letter-spacing:.2em;text-transform:uppercase;color:#D4AF6A">${esc(sub)}</div>` : ''}<div style="font-size:1.4rem;font-family:serif">${esc(document.getElementById('bTitle').value)}</div>${desc ? `<div style="font-size:.85rem">${esc(desc)}</div>` : ''}${btn && link ? `<span style="display:inline-block;margin-top:8px;background:#B8964C;padding:6px 14px;font-size:.75rem">${esc(btn)}</span>` : ''}</div>`;
    };
    const box = (src) => (src ? `<img src="${esc(src)}" style="width:100%;height:100%;object-fit:cover">` : '') + text();
    document.getElementById('pvDesktop').innerHTML = box(main);
    document.getElementById('pvMobile').innerHTML = box(removed ? main : mob);
    document.getElementById('previewModal').classList.add('open');
}

async function loadVersions(id) {
    const box = document.getElementById('bVersions'), list = document.getElementById('bVersionList');
    box.style.display = 'none';
    try {
        const res = await fetch(`/api/admin/banners/${id}/versions`, { headers: adminHeaders() });
        const json = await res.json();
        if (!res.ok || !(json.data || []).length) return;
        list.innerHTML = json.data.map(v => `<div style="display:flex;align-items:center;gap:10px;margin:6px 0;">
            <img src="${esc(v.image_src)}" alt="" style="width:64px;height:24px;object-fit:cover;border-radius:3px;">
            <span style="flex:1">${esc(v.title)} <span class="text-muted">· ${esc(fmtDate(v.saved_at.replace(' ', 'T') + 'Z'))}</span></span>
            <button type="button" class="btn btn-outline btn-sm" onclick="restoreVersion(${Number(id)}, ${Number(v.id)})">Restore</button></div>`).join('');
        box.style.display = '';
    } catch {}
}

async function restoreVersion(id, version) {
    if (!confirm('Restore this earlier version? The current one is kept in the list so you can undo.')) return;
    const res = await fetch(`/api/admin/banners/${id}/versions/${version}/restore`, { method: 'POST', headers: adminHeaders() });
    if (res.ok) { closeModal(); loadBanners(); } else { alert('Could not restore'); }
}

function editBanner(id) {
    const b = banners.find(x => Number(x.id) === id);
    if (!b) return;
    document.getElementById('bannerModalTitle').textContent = 'Edit Banner';
    document.getElementById('bannerForm').reset();
    document.getElementById('editBannerId').value = b.id;
    document.getElementById('bTitle').value = b.title || '';
    document.getElementById('bLink').value = b.link_url || '';
    document.getElementById('bSeconds').value = b.rotation_time || 5;
    document.getElementById('bOrder').value = b.display_order || 0;
    document.getElementById('bStart').value = toLocalInput(b.start_date);
    document.getElementById('bEnd').value = toLocalInput(b.end_date);
    document.getElementById('bActive').checked = !!b.is_active;
    document.getElementById('imgRequired').style.display = 'none';
    document.getElementById('bSubtitle').value = b.subtitle || '';
    document.getElementById('bDescription').value = b.description || '';
    document.getElementById('bButton').value = b.button_text || '';
    setPreview(b.image_src);
    setMobilePreview(b.mobile_image_src || '');
    loadVersions(b.id);
    document.getElementById('bannerModal').classList.add('open');
}

function closeModal() {
    document.getElementById('bannerModal').classList.remove('open');
}

document.getElementById('bMobile').addEventListener('change', e => {
    const f = e.target.files[0];
    if (f) { setMobilePreview(URL.createObjectURL(f)); document.getElementById('bMobileRemove').checked = false; }
});

document.getElementById('bImage').addEventListener('change', e => {
    const f = e.target.files[0];
    if (f) setPreview(URL.createObjectURL(f));
});

function errorText(json) {
    return json.errors ? Object.values(json.errors).flat().join(', ') : (json.message || 'Failed');
}

document.getElementById('bannerForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('editBannerId').value;
    const file = document.getElementById('bImage').files[0];
    if (!id && !file) { alert('Please choose an image.'); return; }

    const btn = document.getElementById('bannerSaveBtn');
    btn.disabled = true; btn.textContent = 'Saving...';

    const fd = new FormData();
    fd.append('title', document.getElementById('bTitle').value);
    fd.append('link_url', document.getElementById('bLink').value);
    fd.append('rotation_time', document.getElementById('bSeconds').value || 5);
    fd.append('display_order', document.getElementById('bOrder').value || 0);
    fd.append('start_date', fromLocalInput(document.getElementById('bStart').value));
    fd.append('end_date', fromLocalInput(document.getElementById('bEnd').value));
    fd.append('is_active', document.getElementById('bActive').checked ? 1 : 0);
    fd.append('subtitle', document.getElementById('bSubtitle').value);
    fd.append('description', document.getElementById('bDescription').value);
    fd.append('button_text', document.getElementById('bButton').value);
    const mobile = document.getElementById('bMobile').files[0];
    if (mobile) fd.append('mobile_image_file', mobile);
    if (document.getElementById('bMobileRemove').checked) fd.append('remove_mobile_image', 1);
    if (file) fd.append('image_file', file);
    if (id) fd.append('_method', 'PUT'); // multipart bodies are only parsed on POST

    try {
        const res = await fetch(id ? `/api/admin/banners/${id}` : '/api/admin/banners', {
            method: 'POST',
            headers: adminHeaders(),
            body: fd
        });
        const json = await res.json();
        if (res.ok) {
            closeModal();
            loadBanners();
        } else {
            alert('Error: ' + errorText(json));
        }
    } catch (err) {
        alert('Network error');
    } finally {
        btn.disabled = false; btn.textContent = 'Save Banner';
    }
});

async function toggleBanner(id) {
    try {
        const res = await fetch(`/api/admin/banners/${id}/toggle`, { method: 'PUT', headers: adminHeaders() });
        if (res.ok) loadBanners();
        else { const j = await res.json(); alert('Failed: ' + (j.message || 'Error')); }
    } catch { alert('Network error'); }
}

async function deleteBanner(id) {
    if (!confirm('Delete this banner? This cannot be undone.')) return;
    try {
        const res = await fetch(`/api/admin/banners/${id}`, { method: 'DELETE', headers: adminHeaders() });
        if (res.ok) loadBanners();
        else { const j = await res.json(); alert('Failed: ' + (j.message || 'Error')); }
    } catch { alert('Network error'); }
}

loadBanners();
</script>
@endpush
