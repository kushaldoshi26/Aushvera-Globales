<button type="button" class="chat-fab" id="chatFab" aria-expanded="false" aria-controls="chatBox" aria-label="Ask us a question">
    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>
</button>
<section class="chat-box" id="chatBox" hidden aria-label="Shop assistant">
    <header><strong>Ask AUSHVERA</strong><button type="button" id="chatClose" aria-label="Close chat">×</button></header>
    <div class="chat-log" id="chatLog" aria-live="polite"><p class="bot">Namaste! Products, shipping ya payment ke baare mein poochiye. I can't see your orders or give medical advice.</p></div>
    <div id="chatChips" style="display:flex;flex-wrap:wrap;gap:6px;padding:0 10px 8px;">
        <button type="button" data-q="Show all products and prices" style="font:500 .74rem var(--sans);padding:5px 10px;border-radius:999px;border:1px solid #d9d1c0;background:#faf7f1;color:#0b1c2d;cursor:pointer;">Prices</button>
        <button type="button" data-q="How to use Ashvattha Classic?" style="font:500 .74rem var(--sans);padding:5px 10px;border-radius:999px;border:1px solid #d9d1c0;background:#faf7f1;color:#0b1c2d;cursor:pointer;">How to use?</button>
        <button type="button" data-q="Shipping and COD details" style="font:500 .74rem var(--sans);padding:5px 10px;border-radius:999px;border:1px solid #d9d1c0;background:#faf7f1;color:#0b1c2d;cursor:pointer;">Shipping &amp; COD</button>
        <button type="button" data-q="Latest events and blogs" style="font:500 .74rem var(--sans);padding:5px 10px;border-radius:999px;border:1px solid #d9d1c0;background:#faf7f1;color:#0b1c2d;cursor:pointer;">Events</button>
    </div>
    <form id="chatForm" autocomplete="off"><input id="chatInput" maxlength="500" placeholder="Type your question…" aria-label="Your question" required><button type="submit">Send</button></form>
</section>
<script>
(function () {
    const fab = document.getElementById('chatFab'), box = document.getElementById('chatBox'), log = document.getElementById('chatLog');
    const form = document.getElementById('chatForm'), input = document.getElementById('chatInput');
    const history = [];
    const toggle = open => { box.hidden = !open; fab.setAttribute('aria-expanded', open); if (open) input.focus(); };
    fab.addEventListener('click', () => toggle(box.hidden));
    document.getElementById('chatClose').addEventListener('click', () => toggle(false));
    document.getElementById('chatChips')?.addEventListener('click', e => {
        const btn = e.target.closest('button[data-q]'); if (!btn) return;
        input.value = btn.dataset.q; form.requestSubmit();
    });
    const add = (cls, text) => { const p = document.createElement('p'); p.className = cls; p.textContent = text; log.appendChild(p); log.scrollTop = log.scrollHeight; return p; };
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const text = input.value.trim(); if (!text) return;
        input.value = ''; add('me', text);
        const wait = add('bot', '…');
        try {
            const res = await fetch('/api/assistant', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' }, body: JSON.stringify({ message: text, history: history.slice(-6) }) });
            const json = await res.json();
            wait.textContent = res.ok ? json.reply : (res.status === 429 ? 'Please wait a moment before asking again.' : 'Sorry, something went wrong. Please try the Contact page.');
            if (res.ok) history.push({ role: 'user', text }, { role: 'assistant', text: json.reply });
        } catch { wait.textContent = 'Sorry, I could not reach the server.'; }
    });
})();
</script>
