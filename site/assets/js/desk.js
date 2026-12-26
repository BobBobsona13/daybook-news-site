// The editor area: sending files, picking them, and small things on the screens.
(() => {
  const { $, $$, send, say, nap, url } = News;
  const el = (h) => { const t = document.createElement('template'); t.innerHTML = h.trim(); return t.content.firstElementChild; };
  const icon = (p, w = 18) => `<svg width="${w}" height="${w}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
  const I = { up: icon('<path d="m5 14.500 7-7 7 7"/>'), down: icon('<path d="m5 9.500 7 7 7-7"/>'), back: icon('<path d="m14.500 5-7 7 7 7"/>'), next: icon('<path d="m9.500 5 7 7-7 7"/>'), cross: icon('<path d="m6 6 12 12M18 6 6 18"/>'), play: '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.500v15l12.500-7.500Z"/></svg>' };
  const PICTURES = 'image/jpeg,image/png,image/webp,image/gif', VIDEOS = 'video/mp4,video/webm';

  /* ---------- sending a file in pieces, so a big one gets through on every host ---------- */
  async function up(file, tell = () => {}) {
    const video = file.type.startsWith('video/') || /\.(mp4|m4v|mov|webm)$/i.test(file.name), kind = video ? 'video' : 'picture';
    const s = await send('/desk/files/start', { kind, name: file.name, size: file.size }); let at = 0, fails = 0;
    for (;;) {
      const d = new FormData(); d.set('token', s.token); d.set('at', at); d.set('piece', file.slice(at, at + s.piece), 'piece');
      try { const r = await send('/desk/files/piece', d); at = r.got; fails = 0; tell(at / file.size); if (r.done) return video ? await film(file, r.done).catch(() => r.done) : r.done; }
      catch (x) { if (x.status === 409 && x.got !== undefined) { at = x.got; continue; } if (x.status >= 400 && x.status < 500 && x.status !== 429 || ++fails > 5) throw x; await nap(900 * fails); }
    }
  }
  /** The browser can look into the video: how long it is, and a picture to stand for it. */
  async function film(file, m) {
    const v = document.createElement('video'), src = URL.createObjectURL(file), until = (e, t) => new Promise((ok, no) => { v.addEventListener(e, ok, { once: true }); v.addEventListener('error', no, { once: true }); setTimeout(no, t); });
    v.muted = true; v.playsInline = true; v.preload = 'auto'; v.src = src;
    try {
      await until('loadeddata', 12000); const long = Number.isFinite(v.duration) ? v.duration : 0; let poster = 0;
      try {
        const there = until('seeked', 8000); v.currentTime = Math.min(1.5, long / 4); await there;
        const c = document.createElement('canvas'), k = Math.min(1, 1920 / v.videoWidth); c.width = Math.round(v.videoWidth * k); c.height = Math.round(v.videoHeight * k); c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
        const b = await new Promise((r) => c.toBlob(r, 'image/jpeg', .9)); poster = (await up(new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }))).id;
      } catch {}
      return (await send(`/desk/file/${m.id}`, { seconds: long, ...(poster && { poster }) })).done;
    } finally { URL.revokeObjectURL(src); }
  }

  /* ---------- picking files ---------- */
  function pick({ kind = 'picture', many = false, title } = {}) {
    const d = $('#pick'), shelf = $('.shelf', d), bad = $('.bad', d), more = $('.more', d), foot = $('footer', d), input = $('input[type=file]', d), chosen = new Map(); let page = 1, q = '';
    $('h2', d).textContent = title ?? (kind === 'video' ? 'Video' : many ? 'Pictures' : 'Picture'); input.accept = kind === 'video' ? VIDEOS : PICTURES; input.multiple = many; $('.viaLink', d).hidden = kind !== 'video'; $('.viaLink', d).reset(); $('.find', d).reset(); $('.ways .solid span', d).textContent = 'Add from this device';
    return new Promise((done) => {
      let out = null; const end = (l) => { out = l; d.close(); }, wrong = (t = '') => { bad.textContent = t; bad.hidden = !t; };
      const count = () => { foot.hidden = !many || !chosen.size; $('.btn', foot).textContent = `Add ${chosen.size} ${chosen.size === 1 ? 'picture' : 'pictures'}`; };
      const tile = (m) => { const b = el(`<button type="button"><span class="pic${m.small ? '' : ' bare'}">${m.small ? '<img alt="" loading="lazy">' : ''}${m.kind === 'video' ? `<span class="mark">${I.play}<span></span></span>` : ''}</span><b></b></button>`); if (m.small) { $('img', b).src = m.small; $('img', b).style.objectPosition = `${m.fx}% ${m.fy}%`; } if (m.kind === 'video') $('.mark span', b).textContent = m.length || ({ youtube: 'YouTube', vimeo: 'Vimeo' }[m.provider] ?? 'Video'); $('b', b).textContent = m.words || m.name;
        const mark = () => { b.classList.toggle('on', chosen.has(m.id)); b.setAttribute('aria-pressed', chosen.has(m.id)); }; if (many) mark();
        b.onclick = () => { if (!many) return end([m]); if (chosen.has(m.id)) chosen.delete(m.id); else chosen.set(m.id, m); mark(); count(); }; return b; };
      const look = async () => { try { const r = await News.get('/desk/files', { kind, page, ...(q && { q }) }); if (page === 1) shelf.replaceChildren(); shelf.append(...r.list.map(tile)); more.hidden = !r.more; if (!shelf.children.length) shelf.append(el(`<p class="deck empty">${q ? 'Nothing was found.' : 'Nothing here yet.'}</p>`)); } catch (x) { wrong(x.message); } };
      const take = async (files) => { wrong(); const word = $('.ways .solid span', d); input.disabled = true; const got = [];
        for (const [i, f] of files.entries()) { try { const m = await up(f, (p) => { word.textContent = `${files.length > 1 ? `${i + 1} of ${files.length}, ` : ''}${Math.round(p * 100)}%`; }); got.push(m); } catch (x) { wrong(`${f.name}: ${x.message}`); } }
        input.disabled = false; input.value = ''; word.textContent = 'Add from this device'; if (!d.open) return; if (!many && got.length) return end(got); $('.empty', shelf)?.remove(); for (const m of got.reverse()) { chosen.set(m.id, m); shelf.prepend(tile(m)); } count(); };
      input.onchange = () => take([...input.files]); d.ondragover = (e) => e.preventDefault(); d.ondrop = (e) => { e.preventDefault(); take([...e.dataTransfer.files].slice(0, many ? 60 : 1)); };
      $('.viaLink', d).onsubmit = async (e) => { e.preventDefault(); wrong(); try { end([(await send('/desk/files/link', { link: $('.viaLink input', d).value })).done]); } catch (x) { wrong(x.message); } };
      $('.find', d).onsubmit = (e) => { e.preventDefault(); q = $('.find input', d).value.trim(); page = 1; look(); };
      more.onclick = () => { page++; look(); }; $('.btn', foot).onclick = () => end([...chosen.values()]); $('.shut', d).onclick = () => d.close(); d.onclose = () => { shelf.replaceChildren(); done(out); };
      wrong(); count(); d.showModal(); look();
    });
  }
  Object.assign(News, { up, pick, el, I, PICTURES, VIDEOS });

  /* ---------- small things on the screens ---------- */
  $('.places .on')?.scrollIntoView({ inline: 'center', block: 'nearest' });
  for (const l of $$('[data-sort]')) l.addEventListener('click', (e) => { const b = e.target.closest('[data-move]'); if (!b) return; const li = b.closest('li'), to = b.dataset.move < 0 ? li.previousElementSibling : li.nextElementSibling; if (!to) return; if (b.dataset.move < 0) to.before(li); else to.after(li); b.focus(); const s = l.parentElement.querySelector('[data-sorted]'); if (s) s.hidden = false; });
  // a choice that opens a part of the form
  const parts = (r) => { const f = r.closest('fieldset, form').closest('form') ?? document, own = $$(`input[name="${r.name}"][data-show]`, f).map((x) => x.dataset.show), now = $(`input[name="${r.name}"]:checked`, f)?.dataset.show; for (const p of $$('[data-for]', f)) if (own.includes(p.dataset.for)) p.hidden = p.dataset.for !== now; };
  for (const r of $$('input[data-show]')) { if (r.checked) parts(r); r.addEventListener('change', () => parts(r)); }
  for (const x of $$('input[data-now]')) x.addEventListener('change', () => x.form.requestSubmit());
  for (const b of $$('[data-pick]')) { const f = b.closest('.field'), h = $('input[type=hidden]', f), no = $('[data-unpick]', f); b.addEventListener('click', async () => { const l = await pick({ kind: 'picture' }); if (!l) return; h.value = l[0].id; const i = new Image(); i.src = l[0].src; i.alt = ''; $('[data-chosen]', f).replaceChildren(i); if (no) no.hidden = false; }); no?.addEventListener('click', () => { h.value = 0; $('[data-chosen]', f).replaceChildren(); no.hidden = true; }); }
  const colour = $('.colours input'); if (colour) { const mark = () => $$('.colours button').forEach((b) => b.classList.toggle('on', b.dataset.colour === colour.value)); $('.colours').addEventListener('click', (e) => { if (e.target.dataset.colour) { colour.value = e.target.dataset.colour; mark(); } }); colour.addEventListener('input', mark); mark(); }
  const group = $('#group input[name=name]'), badge = $('#group .badge'); if (group && badge) group.addEventListener('input', () => { badge.textContent = group.value || 'Name'; });
  // the point of a picture that has to stay in view
  const aim = $('.aim'); if (aim) aim.addEventListener('click', (e) => { const r = aim.getBoundingClientRect(), x = Math.round((e.clientX - r.left) / r.width * 100), y = Math.round((e.clientY - r.top) / r.height * 100), f = $('#file'); f.fx.value = x; f.fy.value = y; Object.assign($('.focus', aim).style, { left: `${x}%`, top: `${y}%` }); });
  // files dropped on or picked for the shelf
  const add = $('#add'); if (add) {
    const take = async (files) => { let ok = 0; const rows = files.map((f) => { const r = el('<div class="coming"><span></span><i></i></div>'); r.firstChild.textContent = f.name; $('#coming').append(r); return r; });
      for (const [i, f] of files.entries()) { try { await up(f, (p) => rows[i].lastChild.style.setProperty('--at', `${p * 100}%`)); rows[i].remove(); ok++; } catch (x) { rows[i].className = 'coming no'; rows[i].textContent = `${f.name}: ${x.message}`; } }
      add.value = ''; if (ok === files.length) location.href = url('/desk/files'); else if (ok) say(`${ok} added.`, 'Show', () => { location.href = url('/desk/files'); }); };
    add.addEventListener('change', () => take([...add.files])); addEventListener('dragover', (e) => e.preventDefault()); addEventListener('drop', (e) => { e.preventDefault(); if (e.dataTransfer.files.length) take([...e.dataTransfer.files]); });
  }
})();
