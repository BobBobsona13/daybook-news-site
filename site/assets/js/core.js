// What every page of the site needs from its scripts.
window.News = (() => {
  const body = document.body, base = body.dataset.base.slice(0, -2);
  const N = {
    $: (s, r = document) => r.querySelector(s), $$: (s, r = document) => [...r.querySelectorAll(s)], nap: (t) => new Promise((r) => setTimeout(r, t)),
    key: body.dataset.key,
    url: (path, q) => base + path + (q ? (base.includes('?') ? '&' : '?') + new URLSearchParams(q) : ''),
    /** An error has .status and what the site said. */
    async send(path, data, again = true) {
      const d = data instanceof FormData ? data : new URLSearchParams(data ?? {}); let r, j;
      const to = path.href ?? (path.startsWith('http') ? path : N.url(path));
      try { r = await fetch(to, data === undefined ? { headers: { Accept: 'application/json' } } : { method: 'POST', body: d, headers: { Accept: 'application/json', 'X-Form-Key': N.key } }); } catch { throw Object.assign(new Error('The site cannot be reached. Check your connection.'), { status: 0 }); }
      try { j = r.status === 204 ? {} : await r.json(); } catch { throw Object.assign(new Error('This did not work. Try again.'), { status: r.status || 500 }); }
      if (r.ok) return j;
      if (j.key && again) { N.key = j.key; if (d.has('form_key')) d.set('form_key', j.key); return N.send(path, d, false); }
      throw Object.assign(new Error(r.status === 401 || j.key ? 'You are signed out. Sign in on another tab, then try again.' : j.error || 'This did not work.'), j, { status: r.status });
    },
    get: (path, q) => N.send({ href: N.url(path, q) }),
    say(text, word, work) {
      N.$('.toast')?.remove(); const t = document.createElement('div'); t.className = 'toast'; t.setAttribute('role', 'status'); t.append(Object.assign(document.createElement('span'), { textContent: text }));
      if (word) { const b = Object.assign(document.createElement('button'), { type: 'button', textContent: word }); b.onclick = () => { t.remove(); work(); }; t.append(b); }
      (N.$('dialog[open]') ?? body).append(t); setTimeout(() => t.remove(), word ? 9000 : 5000);
    },
    ask(text, yes = 'Yes') {
      return new Promise((done) => {
        const d = document.createElement('dialog'); d.className = 'sure'; d.innerHTML = '<p></p><div><button class="btn solid"></button><button class="btn">Cancel</button></div>'; d.firstChild.textContent = text; const [y, n] = N.$$('button', d); y.textContent = yes;
        y.onclick = () => { d.returnValue = '1'; d.close('1'); }; n.onclick = () => d.close(''); d.onclose = () => { const ok = d.returnValue === '1'; d.remove(); done(ok); }; body.append(d); d.showModal(); n.focus();
      });
    },
  };
  // "Delete this?" before a form goes out
  addEventListener('submit', async (e) => {
    const b = e.submitter; if (!b?.dataset.ask || b.dataset.sure) return;
    e.preventDefault(); e.stopImmediatePropagation();
    if (await N.ask(b.dataset.ask, b.textContent.trim())) { b.dataset.sure = 1; e.target.requestSubmit(b); delete b.dataset.sure; }
  }, true);
  // light and dark without a new page
  N.$('a.mode')?.addEventListener('click', (e) => {
    e.preventDefault(); const h = document.documentElement, dark = h.dataset.mode !== 'dark'; if (dark) h.dataset.mode = 'dark'; else delete h.dataset.mode;
    fetch(N.url('/mode', { to: dark ? 'dark' : 'light', back: '/robots.txt' }), { redirect: 'manual' }); e.currentTarget.setAttribute('aria-label', dark ? 'Light mode' : 'Dark mode');
  });
  return N;
})();
