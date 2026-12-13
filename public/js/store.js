(function () {
  const KEY = 'av_cart';
  const money = n => '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  const read = () => {
    try { return (JSON.parse(localStorage.getItem(KEY)) || []).filter(i => i && i.id > 0 && i.qty > 0); }
    catch (e) { return []; }
  };
  const write = items => {
    try { localStorage.setItem(KEY, JSON.stringify(items)); } catch (e) {}
    badge();
  };
  const badge = () => {
    const count = read().reduce((n, i) => n + i.qty, 0);
    document.querySelectorAll('#cartCount, [data-cart-badge]').forEach(el => {
      el.textContent = count;
      el.hidden = !count;
    });
  };
  const setQty = (id, qty) => {
    const items = read();
    const found = items.find(i => i.id === id);
    if (qty < 1) return write(items.filter(i => i.id !== id));
    if (found) found.qty = Math.min(20, qty); else items.push({ id, qty: Math.min(20, qty) });
    write(items);
  };
  const add = (id, qty) => setQty(id, (read().find(i => i.id === id)?.qty || 0) + qty);

  let timer;
  const toast = () => {
    const el = document.getElementById('toast');
    el.classList.add('show');
    clearTimeout(timer);
    timer = setTimeout(() => el.classList.remove('show'), 2600);
  };

  const node = (tag, cls, text) => {
    const el = document.createElement(tag);
    if (cls) el.className = cls;
    if (text !== undefined) el.textContent = text;
    return el;
  };

  // Cart and checkout summaries are always priced by the server.
  const summary = document.querySelector('[data-summary]');
  let coupon = '';
  try { coupon = sessionStorage.getItem('av_coupon') || ''; } catch (e) {}

  async function refresh() {
    if (!summary) return;
    const lines = document.getElementById('lines');
    const status = document.getElementById('cartStatus');
    let quote;
    try {
      const res = await fetch(summary.dataset.summary, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json', Accept: 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ items: read(), coupon })
      });
      if (!res.ok) throw new Error();
      quote = await res.json();
    } catch (e) {
      status.textContent = 'Could not load your cart. Please refresh the page.';
      status.hidden = false;
      return;
    }

    // Drop products that no longer exist.
    write(read().filter(i => quote.lines.some(l => l.id === i.id)));

    const empty = !quote.lines.length;
    document.getElementById('emptyCart').hidden = !empty;
    document.getElementById('fullCart').hidden = empty;

    const editable = lines.dataset.editable === '1';
    lines.replaceChildren(...quote.lines.map(l => {
      const row = node('div', 'line');
      const img = node('img'); img.src = l.image; img.alt = l.name;
      const info = node('div');
      const name = node('a', '', l.name); name.href = l.url;
      info.append(name, node('div', 'muted small', money(l.price) + (editable ? ' each' : ' × ' + l.qty)));
      const end = node('div', 'end');
      end.append(node('div', 'price', money(l.total)));
      if (editable) {
        const box = node('span', 'qty');
        const minus = node('button', '', '−'), plus = node('button', '', '+');
        minus.type = plus.type = 'button';
        minus.setAttribute('aria-label', 'Decrease quantity');
        plus.setAttribute('aria-label', 'Increase quantity');
        minus.onclick = () => { setQty(l.id, l.qty - 1); refresh(); };
        plus.onclick = () => { setQty(l.id, l.qty + 1); refresh(); };
        box.append(minus, node('output', '', l.qty), plus);
        const remove = node('button', 'link small', 'Remove');
        remove.type = 'button';
        remove.onclick = () => { setQty(l.id, 0); refresh(); };
        end.append(box, document.createElement('br'), remove);
      }
      row.append(img, info, end);
      return row;
    }));

    const problems = [...quote.problems, quote.coupon_error].filter(Boolean);
    status.textContent = problems.join(' ');
    status.hidden = !problems.length;

    document.getElementById('subtotal').textContent = money(quote.subtotal);
    document.getElementById('discountRow').style.display = quote.discount ? 'flex' : 'none';
    document.getElementById('discount').textContent = '−' + money(quote.discount);
    document.getElementById('total').textContent = money(quote.total);

    const cartField = document.getElementById('cartField');
    if (cartField) {
      cartField.value = JSON.stringify(read());
      document.getElementById('couponField').value = quote.coupon || '';
    }
    const go = document.getElementById('goCheckout');
    if (go) go.toggleAttribute('disabled', quote.problems.length > 0);
  }

  document.addEventListener('click', e => {
    const button = e.target.closest('[data-add]');
    if (button) {
      const input = document.getElementById('buyQty');
      const qty = button.hasAttribute('data-use-qty') && input ? Number(input.value) : 1;
      add(Number(button.dataset.add), qty);
      if (button.dataset.then) location.href = button.dataset.then; else toast();
    }
    const step = e.target.closest('[data-step]');
    if (step) {
      const input = document.getElementById('buyQty');
      input.value = Math.max(1, Math.min(20, Number(input.value) + Number(step.dataset.step)));
    }
    const thumb = e.target.closest('[data-photo]');
    if (thumb) {
      document.getElementById('mainPhoto').src = thumb.dataset.photo;
      thumb.parentElement.querySelectorAll('button').forEach(b => b.classList.toggle('on', b === thumb));
    }
    if (e.target.closest('#burger')) {
      const open = document.getElementById('nav').classList.toggle('open');
      e.target.closest('#burger').setAttribute('aria-expanded', open);
    }
  });

  const applyButton = document.getElementById('applyCoupon');
  if (applyButton) {
    const input = document.getElementById('couponInput');
    input.value = coupon;
    const apply = () => {
      coupon = input.value.trim();
      try { sessionStorage.setItem('av_coupon', coupon); } catch (e) {}
      refresh();
    };
    applyButton.onclick = apply;
    input.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); apply(); } });
  }

  document.querySelectorAll('form[data-confirm]').forEach(form =>
    form.addEventListener('submit', e => { if (!confirm(form.dataset.confirm)) e.preventDefault(); }));

  if (document.querySelector('[data-order-placed]')) {
    write([]);
    try { sessionStorage.removeItem('av_coupon'); } catch (e) {}
  }

  // Scroll reveal animations across frontend pages.
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const targets = document.querySelectorAll([
    'main .section .split > *',
    'main .section .pillar',
    'main .section .purity > div',
    'main .section .card',
    'main .section .ritual-step',
    'main .section .center > h2',
    'main .section .center > .rule',
    'main .section .center > p',
    'main .ritual-row .split > *',
    'main .panel',
    '.footer-top',
    '.footer-columns > *'
  ].join(','));

  if (!reduceMotion && targets.length && 'IntersectionObserver' in window) {
    const groups = new Map();
    targets.forEach(el => {
      if (el.closest('.hero, .banner-carousel, .auth-card')) return;
      el.classList.add('reveal');
      const parent = el.parentElement;
      const idx = groups.get(parent) || 0;
      if (idx > 0 && idx <= 4) el.dataset.delay = String(idx);
      groups.set(parent, idx + 1);
    });

    const io = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('.reveal').forEach(el => io.observe(el));
  }

  window.addEventListener('storage', () => { badge(); refresh(); });
  badge();
  refresh();
})();
