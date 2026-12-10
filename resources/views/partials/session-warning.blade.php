<div class="idle" id="idle" role="alertdialog" aria-modal="true" aria-labelledby="idle-title" hidden>
    <div class="idle-box">
        <h2 id="idle-title">Still there?</h2>
        <p>For your safety you will be signed out in <strong id="idle-left"></strong>.</p>
        <button type="button" class="idle-main" id="idle-keep">Continue Session</button>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="idle-alt">Log Out</button></form>
    </div>
</div>
<style>
.idle[hidden]{display:none}
.idle{position:fixed;inset:0;z-index:1000;background:rgba(11,28,45,.72);display:grid;place-items:center;padding:16px}
.idle-box{background:#f7f4ee;border-top:3px solid #b8964c;border-radius:12px;max-width:380px;width:100%;padding:28px;text-align:center;font-family:Inter,sans-serif;color:#2b2b30}
.idle-box h2{font:600 1.6rem 'Playfair Display',Georgia,serif;color:#0b1c2d;margin:0 0 10px}
.idle-box button{width:100%;height:46px;margin-top:12px;border-radius:6px;font-weight:600;cursor:pointer}
.idle-main{background:#0b1c2d;color:#fff;border:0}
.idle-alt{background:transparent;color:#0b1c2d;border:1px solid #b8964c}
</style>
<script>
(function () {
    const box = document.getElementById('idle'), label = document.getElementById('idle-left');
    const headers = {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
    let left = null, ticking = null;
    const expired = () => { window.location.href = @json(route('login')); };

    function apply(response) {
        if (response.status === 401) { expired(); return; }
        return response.ok && response.json().then(d => { left = d.seconds_left; draw(); });
    }
    function draw() {
        if (left === null) return;
        box.hidden = left > 120;
        label.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
    }
    function check() {
        fetch(@json(route('session.status', [], false)), {headers: {...headers, 'X-Background': '1'}, credentials: 'same-origin'}).then(apply).catch(() => {});
    }
    ticking = setInterval(() => { if (left !== null && left > 0) { left--; draw(); if (!left) check(); } }, 1000);
    setInterval(check, 30000);
    check();
    document.getElementById('idle-keep').addEventListener('click', () => {
        fetch(@json(route('session.keep', [], false)), {method: 'POST', credentials: 'same-origin', headers: {...headers, 'X-CSRF-TOKEN': @json(csrf_token())}}).then(apply);
    });
})();
</script>
