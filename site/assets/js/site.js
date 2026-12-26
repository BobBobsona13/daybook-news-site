// Reading: galleries, videos, likes and comments without a new page. All of it also works without this file.
(() => {
  const { $, $$, send, say, url } = News;

  // the section you are in stands in sight, however many there are
  const tab = $('.tabs [aria-current]'); if (tab) tab.parentElement.scrollLeft = tab.offsetLeft - (tab.parentElement.clientWidth - tab.offsetWidth) / 2;

  /* ---------- galleries ---------- */
  for (const g of $$('.reel')) {
    const all = $$('.strip a', g), big = $('.pic img', g), cap = $('figcaption', g); if (!all.length) continue; let at = 0;
    const show = (n) => {
      at = (n + all.length) % all.length; const a = all[at], small = $('img', a);
      big.removeAttribute('srcset'); big.srcset = a.dataset.set; big.src = a.href; big.alt = a.dataset.alt; big.width = small.width; big.height = small.height; big.style.objectPosition = a.dataset.at;
      all.forEach((x, i) => { x.classList.toggle('on', i === at); if (i === at) x.setAttribute('aria-current', 'true'); else x.removeAttribute('aria-current'); });
      const s = a.parentElement; s.scrollTo({ left: a.offsetLeft - s.clientWidth / 2 + a.clientWidth / 2, behavior: 'smooth' });
      $('b', cap).textContent = `${at + 1} of ${all.length}`; $('i', cap).textContent = a.dataset.text; $('span', cap).textContent = a.dataset.by ? `Photo: ${a.dataset.by}` : '';
      new Image().srcset = all[(at + 1) % all.length].dataset.set;
    };
    all.forEach((a, i) => a.addEventListener('click', (e) => { if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); show(i); }));
    $('.back', g)?.addEventListener('click', () => show(at - 1)); $('.step.next', g)?.addEventListener('click', () => show(at + 1));
    g.addEventListener('keydown', (e) => { if (e.key === 'ArrowLeft') show(at - 1); else if (e.key === 'ArrowRight') show(at + 1); });
    let x = null; const pic = $('.pic', g); pic.addEventListener('touchstart', (e) => { x = e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
    pic.addEventListener('touchend', (e) => { if (x === null) return; const d = e.changedTouches[0].clientX - x; if (Math.abs(d) > 40) show(at + (d < 0 ? 1 : -1)); x = null; });
  }

  /* ---------- videos: nothing is loaded from elsewhere before somebody presses play ---------- */
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a.play'); if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); const box = a.parentElement;
    let v; if (a.dataset.frame) { v = document.createElement('iframe'); v.src = a.dataset.frame; v.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media'; v.allowFullscreen = true; v.title = 'Video'; v.referrerPolicy = 'strict-origin-when-cross-origin'; }
    else { v = document.createElement('video'); v.controls = true; v.autoplay = true; v.playsInline = true; v.src = a.href; v.onerror = () => say('This browser cannot play the video.'); }
    a.remove(); box.classList.add('playing'); box.append(v); v.focus();
  });

  document.addEventListener('click', async (e) => {
    const a = e.target.closest('a.copy'); if (!a) return; e.preventDefault();
    const link = $('link[rel=canonical]')?.href ?? a.href; try { await navigator.clipboard.writeText(link); say('Link copied.'); } catch { prompt('Copy this link', link); }
  });

  /* ---------- likes ---------- */
  const like = async (b) => {
    if (b.dataset.busy) return; b.dataset.busy = 1; const [kind, id, want] = b.value.split('-');
    const same = $$(`button[value="${kind}-${id}-0"], button[value="${kind}-${id}-1"]`);
    try { const r = await send('/like', { like: b.value });
      for (const x of same) { x.classList.toggle('on', r.on); x.setAttribute('aria-pressed', r.on); x.value = `${kind}-${id}-${r.on ? 0 : 1}`; $('svg', x).setAttribute('fill', r.on ? 'currentColor' : 'none'); const n = kind === 'a' ? $('b', x) : $('span', x); n.textContent = kind === 'a' && !r.likes ? '' : r.likes.toLocaleString('en'); }
    } catch (x) { say(x.message); } delete b.dataset.busy;
  };

  /* ---------- comments ---------- */
  const talks = $('.talks'), list = talks && $('ol.list', talks), box = talks && $('#write', talks);
  const put = (r) => {
    $('h2', talks).textContent = r.title; for (const b of $$('.bar a[href="#comments"] b')) b.textContent = r.count.toLocaleString('en');
    const old = document.getElementById(`c-${r.root}`); const t = document.createElement('template'); t.innerHTML = r.html; const now = t.content.firstElementChild;
    if (old && now) old.replaceWith(now); else if (old) old.remove(); else if (now) list.prepend(now);
    $('.none', talks)?.remove(); if (r.note) say(r.note); return now;
  };
  const form = (label, button, text = '') => { const f = document.createElement('form'); f.className = 'write under'; f.innerHTML = '<label></label><textarea rows="3" maxlength="3000"></textarea><div><button class="btn solid"></button><button type="button" class="btn">Cancel</button></div>'; const i = `t${Math.random().toString(36).slice(2)}`; $('label', f).textContent = label; $('label', f).htmlFor = i; const a = $('textarea', f); a.id = i; a.value = text; const [go, no] = $$('button', f); go.textContent = button; no.onclick = () => f.remove(); return f; };
  const open = (li, f, work) => {
    $$('.write.under', talks).forEach((x) => { if (!$('textarea', x).value.trim() || x.closest('.say') === li) x.remove(); }); $('.acts', li).after(f); const a = $('textarea', f); a.focus(); a.setSelectionRange(a.value.length, a.value.length);
    f.onsubmit = async (e) => { e.preventDefault(); const b = $('.solid', f); b.disabled = true; try { await work(a.value, f); } catch (x) { say(x.message); b.disabled = false; a.focus(); } };
  };
  if (talks) {
    box?.addEventListener('submit', async (e) => {
      e.preventDefault(); const b = $('.solid', box), a = $('textarea', box); b.disabled = true;
      try { const now = put(await send('/comment', new FormData(box))); a.value = ''; $('[name=parent]', box).value = 0; now?.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (x) { say(x.message); a.focus(); } b.disabled = false;
    });
    talks.addEventListener('submit', async (e) => {
      const b = e.submitter; if (!e.target.matches('.acts') || !b) return; e.preventDefault();
      if (b.name === 'like') return like(b);
      b.disabled = true; try { const to = b.formAction, r = await send(to, { on: b.value || 1 }); put(r); if (b.dataset.do === 'hide') say('Hidden.', 'Undo', async () => { try { put(await send(to, { on: 0 })); } catch (x) { say(x.message); } }); } catch (x) { say(x.message); b.disabled = false; }
    });
    talks.addEventListener('click', async (e) => {
      const a = e.target.closest('a'); if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return; const li = a.closest('.say');
      if (a.dataset.reply && News.key) { e.preventDefault(); const id = a.dataset.reply; open(li, form(`Reply to ${$('.who b', li).textContent}`, 'Post reply'), async (text, f) => { const r = await send('/comment', { article: $('[name=article]', box).value, parent: id, text }); f.remove(); put(r); }); }
      else if (a.dataset.change) { e.preventDefault(); const id = a.dataset.change; open(li, form('Change your comment', 'Save', $('.acts', li).dataset.text), async (text, f) => { const r = await send(`/comment/${id}/change`, { text }); f.remove(); put(r); }); }
      else if (a.dataset.report && News.key) { e.preventDefault(); const id = a.dataset.report; const f = form('What is wrong with it?', 'Report'); $('textarea', f).maxLength = 300; open(li, f, async (why) => { const r = await send(`/comment/${id}/report`, { why }); f.remove(); a.remove(); say(r.note); }); }
      else if (a.dataset.sort || a.matches('.more')) {
        e.preventDefault(); const sort = a.dataset.sort ?? talks.dataset.sort, page = a.dataset.sort ? 1 : +talks.dataset.page + 1; a.style.pointerEvents = 'none';
        try {
          const r = await News.get(`/comments/${talks.dataset.article}`, { sort, page }); const t = document.createElement('template'); t.innerHTML = r.html;
          for (const x of $$('.say[id]', t.content)) if (page > 1 && list.querySelector(`#${x.id}`)) x.remove();
          if (page === 1) { list.replaceChildren(); $('.only', talks)?.remove(); $('.allof', talks)?.remove(); $('.earlier', talks)?.remove(); } list.append(t.content); talks.dataset.sort = sort; talks.dataset.page = page;
          for (const x of $$('.sorts a', talks)) { x.classList.toggle('on', x.dataset.sort === sort); if (x.dataset.sort === sort) x.setAttribute('aria-current', 'true'); else x.removeAttribute('aria-current'); }
          let m = $('a.more', talks); if (!r.more) m?.remove(); else if (!m) { m = document.createElement('a'); m.className = 'btn more'; m.href = '#comments'; m.textContent = 'Show more comments'; list.after(m); }
        } catch (x) { say(x.message); } a.style.pointerEvents = '';
      }
    });
  }
  document.addEventListener('submit', (e) => { if (e.submitter?.name === 'like' && e.submitter.value[0] === 'a') { e.preventDefault(); like(e.submitter); } });
  // coming from a link to one comment
  const one = /^#c-\d+$/.test(location.hash) && $(location.hash); if (one) one.scrollIntoView({ block: 'center' });

  /* ---------- own ads: counted once somebody has really seen them ---------- */
  const spots = $$('[data-spot]'); if (spots.length && 'IntersectionObserver' in window) {
    const seen = new Set(); let t = 0; const tell = () => { if (seen.size) navigator.sendBeacon(url('/shown'), new URLSearchParams({ ids: [...seen].join() })); seen.clear(); };
    const o = new IntersectionObserver((l) => { for (const x of l) if (x.isIntersecting) { seen.add(x.target.dataset.spot); o.unobserve(x.target); clearTimeout(t); t = setTimeout(tell, 1500); } }, { threshold: .5 }); spots.forEach((s) => o.observe(s)); addEventListener('pagehide', tell);
  }
})();
