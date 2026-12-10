// A hint only; the server makes the real decision.
document.querySelectorAll('input[data-strength]').forEach(input => {
    const out = input.nextElementSibling;
    input.addEventListener('input', () => {
        const v = input.value;
        if (!v) { out.textContent = ''; return; }
        const kinds = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter(r => r.test(v)).length;
        const level = v.length < 12 ? 0 : (v.length >= 16 || kinds >= 3) && new Set(v).size > 7 ? 2 : 1;
        out.textContent = [`Too short: ${12 - v.length} more characters`, 'Fair: a longer phrase is stronger', 'Strong password'][level];
        out.dataset.level = level;
    });
});
