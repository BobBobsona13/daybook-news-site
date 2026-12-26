// The writing screen. The text is one box to type in, with pictures, videos and quotes standing in it as islands.
(() => {
  const { $, $$, send, say, ask, nap, pick, up, el, I } = News;
  const A = JSON.parse($('#article').textContent), page = $('#page'), prose = $('#prose'), act = $('#act'), leadBox = $('#lead'), saved = $('#saved'), media = new Map(Object.entries(A.media).map(([k, v]) => [+k, v])), may = A.write;
  const know = (m) => { media.set(m.id, m); return m; }, esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  let lead = A.doc.lead, rev = A.rev, last = '', dirty = false, busy = null, timer = 0, first = 0, stuck = false;

  /* ---------- islands ---------- */
  const img = (m, big) => m && (big ? m.src : m.small) ? `<img src="${esc(big ? m.src : m.small)}" alt="" style="object-position:${m.fx}% ${m.fy}%">` : '';
  const tools = (own = '') => `<div class="isle-bar">${own}<span class="end"><button type="button" data-i="up" aria-label="Up" title="Up">${I.up}</button><button type="button" data-i="down" aria-label="Down" title="Down">${I.down}</button><button type="button" data-i="gone" aria-label="Remove" title="Remove">${I.cross}</button></span></div>`;
  const line = (k, v, hint, cls = '') => `<input class="${cls}" data-k="${k}" value="${esc(v)}" placeholder="${hint}" aria-label="${hint}" maxlength="${k === 'text' ? 400 : k === 'alt' ? 300 : 120}">`;
  const tile = (g) => { const m = media.get(g.m); return `<li data-m="${g.m}"><div class="pic">${img(m)}<span class="on-it"><button type="button" data-t="back" aria-label="Before">${I.back}</button><button type="button" data-t="next" aria-label="After">${I.next}</button><button type="button" data-t="gone" aria-label="Remove">${I.cross}</button></span></div>${line('text', g.text, 'Text')}${line('credit', g.credit, 'Photo by')}</li>`; };
  const isle = (b) => {
    const m = media.get(b.m); let h = '';
    if (b.t === 'pic') h = `<div class="pic">${img(m, true)}</div><div class="under-pic">${line('text', b.text, 'Text under the picture')}${line('credit', b.credit, 'Photo by')}${line('alt', b.alt, 'What it shows, for people who cannot see it', 'all')}</div>${tools(`<button type="button" data-i="change">Change</button><button type="button" data-i="wide" aria-pressed="${b.wide}">${b.wide ? 'Make it smaller' : 'Make it wide'}</button>`)}`;
    if (b.t === 'video') h = `<div class="pic${m?.src ? '' : ' bare'}">${img(m, true)}<span class="mark">${I.play}<span>${esc(m?.length || { youtube: 'YouTube', vimeo: 'Vimeo' }[m?.provider] || 'Video')}</span></span></div><div class="under-pic">${line('text', b.text, 'Text under the video')}${line('credit', b.credit, 'Video by')}</div>${tools(m?.may ? '<button type="button" data-i="cover">Change its picture</button>' : '')}`;
    if (b.t === 'gallery') h = `${line('title', b.title, 'Title of the gallery', 'title')}<ul class="tiles">${b.i.map(tile).join('')}</ul>${tools('<button type="button" data-i="more">Add pictures</button>')}`;
    if (b.t === 'quote') h = `<textarea data-k="x" rows="1" placeholder="Quote" aria-label="Quote" maxlength="600">${esc(b.x)}</textarea><div class="under-pic">${line('by', b.by, 'Who said it', 'all')}</div>${tools()}`;
    const f = el(`<figure class="isle" contenteditable="false" data-b="${b.t}" data-m="${b.m ?? 0}" data-wide="${b.wide ? 1 : 0}">${h}</figure>`); if (!may) $$('input, textarea, button', f).forEach((x) => { x.disabled = true; }); return f;
  };
  const block = (b) => { if (b.t === 'p') return el(`<p>${b.h}</p>`); if (b.t === 'h') return el(`<h2>${esc(b.x)}</h2>`); if (b.t === 'ul' || b.t === 'ol') return el(`<${b.t}>${b.i.map((i) => `<li>${i}</li>`).join('')}</${b.t}>`); return isle(b); };
  const blank = () => el('<p><br></p>');

  /** Always somewhere to put the cursor, and only blocks at the top level. */
  const settle = () => {
    for (const n of [...prose.childNodes]) {
      if (n.nodeType === 3) { if (n.data.trim()) { const p = document.createElement('p'), s = getSelection(), at = s.anchorNode === n ? s.anchorOffset : -1; n.before(p); p.append(n); if (at >= 0) s.collapse(n, at); } else n.remove(); continue; }
      if (n.nodeType !== 1) { n.remove(); continue; }
      const inner = n.matches('p, div') && [...n.children].find((x) => x.matches('ul, ol, h2, p, figure'));
      if (inner) { const s = getSelection(), keep = s.rangeCount ? [s.anchorNode, s.anchorOffset] : null; n.replaceWith(...n.childNodes); if (keep?.[0].isConnected && prose.contains(keep[0])) s.collapse(...keep); settle(); return; }
      if (n.matches('b, i, a, br, span, strong, em')) { const p = document.createElement('p'); n.before(p); p.append(n); }
    }
    const l = [...prose.children]; if (!l.length || l[0].matches('.isle')) prose.prepend(blank()); for (const n of $$('.isle', prose)) if (!n.nextElementSibling || n.nextElementSibling.matches('.isle')) n.after(blank());
    prose.classList.toggle('none', prose.children.length === 1 && !prose.textContent.trim() && !$('.isle, li', prose));
  };
  const val = (f, k) => $(`[data-k=${k}]`, f)?.value ?? '';
  const facts = (n) => { const t = n.dataset.b, m = +n.dataset.m; if (t === 'pic') return { t, m, text: val(n, 'text'), credit: val(n, 'credit'), alt: val(n, 'alt'), wide: n.dataset.wide === '1' }; if (t === 'video') return { t, m, text: val(n, 'text'), credit: val(n, 'credit') }; if (t === 'quote') return { t, x: val(n, 'x'), by: val(n, 'by') }; return { t, title: val(n, 'title'), i: $$('li', n).map((g) => ({ m: +g.dataset.m, text: val(g, 'text'), credit: val(g, 'credit') })) }; };
  const read = () => [...prose.children].flatMap((n) => {
    if (n.matches('.busy')) return [];
    if (n.matches('.isle')) return [facts(n)];
    if (/^H\d$/.test(n.tagName)) return [{ t: 'h', x: n.textContent }];
    if (n.matches('ul, ol')) return [{ t: n.tagName.toLowerCase(), i: $$(':scope > li', n).map((x) => x.innerHTML) }];
    return n.textContent.trim() ? [{ t: 'p', h: n.innerHTML }] : [];
  });

  /* ---------- the picture on top ---------- */
  const drawLead = (t = {}) => {
    const m = media.get(lead), v = (k) => esc(t[k] ?? page.elements[k]?.value ?? A.doc[k] ?? '');
    const lines = `<div class="under-pic"><input name="lead_text" form="page" value="${v('lead_text')}" placeholder="Text under the picture" aria-label="Text under the picture" maxlength="400"><input name="lead_credit" form="page" value="${v('lead_credit')}" placeholder="Photo by" aria-label="Photo by" maxlength="120"><input class="all" name="lead_alt" form="page" value="${v('lead_alt')}" placeholder="What it shows, for people who cannot see it" aria-label="What it shows, for people who cannot see it" maxlength="300"></div>`;
    leadBox.innerHTML = m ? `<figure class="fig hold"><div class="pic">${img(m, true)}${m.may && may ? `<span class="focus" style="left:${m.fx}%;top:${m.fy}%" title="This point stays in view"></span>` : ''}${may ? '<div class="over"><button type="button" class="btn" data-l="pick">Change picture</button><button type="button" class="btn" data-l="gone">Remove</button></div>' : ''}</div>${lines}</figure>` : may ? '<div class="none-yet"><button type="button" class="btn" data-l="pick">Add the main picture</button></div>' : '';
    if (!may) $$('input', leadBox).forEach((x) => { x.disabled = true; }); place();
  };
  // the picture is cut to the frame, so the point stands where that part of it really is
  const place = () => { const i = $('.hold img', leadBox), f = $('.hold .focus', leadBox), m = media.get(lead); if (!i || !f) return; const go = () => { const { w, h, dx, dy } = cut(i, m); f.style.left = `${m.fx / 100 * w + dx}px`; f.style.top = `${m.fy / 100 * h + dy}px`; }; if (i.complete && i.naturalWidth) go(); else i.onload = go; };
  const cut = (i, m) => { const k = Math.max(i.clientWidth / i.naturalWidth, i.clientHeight / i.naturalHeight), w = i.naturalWidth * k, h = i.naturalHeight * k; return { w, h, dx: (i.clientWidth - w) * m.fx / 100, dy: (i.clientHeight - h) * m.fy / 100 }; };
  let aiming = 0;
  leadBox.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-l]');
    if (b?.dataset.l === 'pick') { const l = await pick({ kind: 'picture' }); if (l) setLead(know(l[0])); }
    else if (b?.dataset.l === 'gone') { const was = lead, t = Object.fromEntries(['lead_text', 'lead_credit', 'lead_alt'].map((k) => [k, page.elements[k].value])); lead = 0; drawLead(); changed(); say('Picture removed.', 'Undo', () => { lead = was; drawLead(t); changed(); }); }
    else if (e.target.matches('.hold img')) { const i = e.target, m = media.get(lead); if (!m.may || !may) return; const r = i.getBoundingClientRect(), { w, h, dx, dy } = cut(i, m); m.fx = Math.round(Math.max(0, Math.min(1, (e.clientX - r.left - dx) / w)) * 100); m.fy = Math.round(Math.max(0, Math.min(1, (e.clientY - r.top - dy) / h)) * 100); i.style.objectPosition = `${m.fx}% ${m.fy}%`; place(); clearTimeout(aiming); aiming = setTimeout(() => send(`/desk/file/${m.id}`, { fx: m.fx, fy: m.fy }).catch((x) => say(x.message)), 500); }
  });
  const setLead = (m) => { lead = m.id; drawLead({ lead_text: page.elements.lead_text?.value || m.words, lead_credit: m.credit || page.elements.lead_credit?.value, lead_alt: m.alt }); changed(); };
  addEventListener('resize', place);

  /* ---------- saving ---------- */
  const doc = () => {
    const f = new FormData(page), d = { lead, body: read() }; for (const k of ['headline', 'deck', 'section', 'byline', 'opening', 'comments_on', 'topics', 'lead_text', 'lead_credit', 'lead_alt']) if (f.has(k)) d[k] = f.get(k);
    for (const k of ['likes_on', 'comment_likes_on', 'ads_on']) { const x = page.elements[k]; if (x && !x.disabled) d[k] = x.checked; } if (d.section) d.section = +d.section; return d;
  };
  const kept = `write-${A.id}`, hold = (d) => { try { localStorage.setItem(kept, JSON.stringify({ rev, at: Date.now(), d })); } catch {} }, drop = () => { try { localStorage.removeItem(kept); } catch {} };
  const tell = (t) => { if (saved) saved.textContent = t; };
  function changed() { if (!may) return; const now = JSON.stringify(doc()); if (now === last) return; dirty = true; hold(now); if (stuck) return; if (!busy) tell('Not saved yet'); first ||= Date.now(); clearTimeout(timer); timer = setTimeout(save, Math.max(200, Math.min(2500, first + 15000 - Date.now()))); }
  /** true when everything on the screen is on the server */
  async function save() {
    clearTimeout(timer); if (busy) { await busy; } if (!may) return true; const now = JSON.stringify(doc()); if (now === last) { dirty = false; return !stuck; } if (stuck) return false;
    first = 0; tell('Saving'); let ok = false; const work = (async () => {
      try { const r = await send(`/desk/write/${A.id}/save`, { data: now, rev }); rev = r.rev; last = now; ok = true; for (const b of $$('[data-still]')) delete b.dataset.still; dirty = JSON.stringify(doc()) !== now; if (dirty) changed(); else drop(); tell(A.live ? `Changes saved at ${r.at}, not published yet` : `Saved at ${r.at}`); }
      catch (x) { tell('Not saved'); if (x.status === 409 && x.rev) conflict(x); else if (x.status === 403 || x.status === 410 || x.status === 422) { say(x.message); } else { say(x.message); clearTimeout(timer); timer = setTimeout(save, 8000); } }
    })(); busy = work; await work; busy = null; return ok && !dirty ? true : ok ? save() : false;
  }
  const note = (id, text, ...buttons) => { $(`#${id}`)?.remove(); if (!text) return; const n = el(`<div class="note" id="${id}"><p></p><div></div></div>`); n.firstChild.textContent = text; for (const [w, f] of buttons) { const b = el('<button type="button" class="btn"></button>'); b.textContent = w; b.onclick = () => { n.remove(); f(); }; n.lastChild.append(b); } $('#notes').append(n); };
  const conflict = (x) => { stuck = true; note('n-conflict', `${x.message} What is on your screen is not saved.`, ['Open the other text', () => { dirty = false; drop(); location.reload(); }], ['Keep mine', () => { stuck = false; rev = x.rev; save(); }]); scrollTo({ top: 0, behavior: 'smooth' }); };
  addEventListener('beforeunload', (e) => { if (dirty || busy) { save(); e.preventDefault(); } });
  page.addEventListener('input', changed); page.addEventListener('change', changed); page.addEventListener('submit', (e) => { e.preventDefault(); save(); });
  $('#set').addEventListener('input', (e) => { if (e.target.form === page) changed(); }); $('#set').addEventListener('change', (e) => { if (e.target.form === page) changed(); });
  act.addEventListener('submit', async (e) => {
    const b = e.submitter; if (b.dataset.ready) return; e.preventDefault(); if (b.dataset.ask && !b.dataset.sure) return;
    const what = b.value; if (['bin', 'burn', 'restore', 'drop'].includes(what)) dirty = false; else if (!await save()) return; else if (b.dataset.still) return say('Nothing was changed.');
    if (what === 'drop') drop(); clearTimeout(timer); last = JSON.stringify(doc()); dirty = false;
    await nap(0); b.dataset.ready = b.dataset.sure = 1; act.requestSubmit(b); delete b.dataset.ready; delete b.dataset.sure;      // a form that is being sent cannot be sent again before this one is through
  });
  $('#preview')?.addEventListener('click', async (e) => { e.preventDefault(); const to = e.currentTarget.href, w = open('about:blank', '_blank'); await save(); if (w) w.location = to; else location.href = to; });

  /* ---------- draw what is there ---------- */
  prose.append(...A.doc.body.map(block)); drawLead(A.doc); if (may) settle(); last = JSON.stringify(doc());
  $('[name=section]')?.addEventListener('change', (e) => { page.className = `sheet page s-${e.target.value}`; });
  if (!may) return;
  document.execCommand('defaultParagraphSeparator', false, 'p'); document.execCommand('styleWithCSS', false, false);
  for (const k of ['headline', 'deck']) page.elements[k].addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); if (k === 'headline') page.elements.deck.focus(); else caret(prose.firstElementChild, false); } });
  if (!A.doc.headline) page.elements.headline.focus();
  // text that never reached the server, from this device
  try { const c = JSON.parse(localStorage.getItem(kept)); if (c && c.d !== last && Date.now() - c.at < 864e5 * 7) note('n-kept', 'There is text on this device that was not saved.', ['Use it', () => { const d = JSON.parse(c.d); lead = d.lead ?? lead; for (const k of ['headline', 'deck', 'byline', 'topics']) if (d[k] !== undefined && page.elements[k]) page.elements[k].value = d[k]; prose.replaceChildren(...(d.body ?? []).filter((b) => !b.m || media.has(b.m)).map((b) => b.t === 'gallery' ? { ...b, i: b.i.filter((g) => media.has(g.m)) } : b).map(block)); drawLead(d); settle(); changed(); }], ['Forget it', drop]); else if (c) drop(); } catch {}

  /* ---------- typing ---------- */
  const inText = (e) => !e.target.closest?.('.isle');
  const caret = (n, end = true) => { const r = document.createRange(); r.selectNodeContents(n); r.collapse(!end); const s = getSelection(); s.removeAllRanges(); s.addRange(r); prose.focus({ preventScroll: true }); };
  const here = () => { const s = getSelection(); let n = s.rangeCount ? s.anchorNode : null; if (!n || !prose.contains(n) || n === prose) return n === prose ? prose.children[Math.min(s.anchorOffset, prose.children.length - 1)] ?? null : null; while (n.parentNode !== prose) n = n.parentNode; return n.nodeType === 1 && !n.matches('.isle') ? n : null; };
  let spot = null; document.addEventListener('selectionchange', () => { const h = here(); if (h) spot = h; mark(); });
  prose.addEventListener('input', (e) => { if (inText(e)) settle(); });
  prose.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') return; if (!inText(e)) { if (e.key === 'Enter' && e.target.matches('input')) e.preventDefault(); return; }
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); form.link(); return; } if ((e.ctrlKey || e.metaKey) && e.key === 'u') { e.preventDefault(); return; }
    const s = getSelection(), n = here(); if (!n || !s.isCollapsed) return;
    const r = document.createRange(); r.setStart(n, 0); r.setEnd(s.anchorNode, s.anchorOffset); const start = !r.toString().length, prev = n.previousElementSibling;
    // Backspace never eats a picture: it only takes the empty line away
    if (e.key === 'Backspace' && start && prev?.matches('.isle') && n.matches('p, h2')) { e.preventDefault(); if (n.matches('h2')) document.execCommand('formatBlock', false, 'p'); else if (!n.textContent && n.nextElementSibling && !n.nextElementSibling.matches('.isle')) { const to = n.nextElementSibling; n.remove(); caret(to, false); } return; }
    if (e.key === 'Delete' && n.nextElementSibling?.matches('.isle') && !n.textContent.slice(r.toString().length)) e.preventDefault();
    if (e.key === 'Enter' && !e.shiftKey && n.matches('h2')) { const t = document.createRange(); t.setStart(s.anchorNode, s.anchorOffset); t.setEnd(n, n.childNodes.length); if (!t.toString()) { e.preventDefault(); const p = blank(); n.after(p); caret(p, false); changed(); } }
  });
  addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); save(); } });
  // what is pasted keeps its words, bold, italic, links, lists and headlines, and nothing else
  const tidy = (html) => {
    const d = new DOMParser().parseFromString(html, 'text/html'), out = []; let p = '';
    const end = () => { const h = p.replace(/^(\s|<br>)+|(\s|<br>)+$/g, ''); if (h) out.push(`<p>${h}</p>`); p = ''; };
    const words = (n) => [...n.childNodes].map((c) => { if (c.nodeType === 3) return esc(c.data.replace(/\s+/g, ' ')); if (c.nodeType !== 1 || /^(STYLE|SCRIPT|META|TITLE|LINK)$/.test(c.tagName)) return ''; if (c.tagName === 'BR') return '<br>'; const s = c.style, x = words(c); if (!x.trim()) return x; let h = x; const b = /^(B|STRONG)$/.test(c.tagName) ? s.fontWeight !== 'normal' && s.fontWeight !== '400' : +s.fontWeight >= 600 || s.fontWeight === 'bold'; if (b) h = `<b>${h}</b>`; if (/^(I|EM)$/.test(c.tagName) || s.fontStyle === 'italic') h = `<i>${h}</i>`; if (c.tagName === 'A' && /^(https?|mailto):/i.test(c.getAttribute('href') ?? '')) h = `<a href="${esc(c.getAttribute('href'))}">${h}</a>`; return h; }).join('');
    const walk = (n) => { for (const c of n.childNodes) { if (c.nodeType === 3) { if (c.data.trim()) p += esc(c.data.replace(/\s+/g, ' ')); continue; } if (c.nodeType !== 1 || /^(STYLE|SCRIPT|META|TITLE|LINK|HEAD)$/.test(c.tagName)) continue;
      if (/^H[1-6]$/.test(c.tagName)) { end(); if (c.textContent.trim()) out.push(`<h2>${esc(c.textContent.trim().replace(/\s+/g, ' '))}</h2>`); } else if (/^[UO]L$/.test(c.tagName)) { end(); const l = [...c.querySelectorAll('li')].map((x) => `<li>${words(x).trim()}</li>`).join(''); if (l) out.push(`<${c.tagName.toLowerCase()}>${l}</${c.tagName.toLowerCase()}>`); }
      else if (c.querySelector('p, div, h1, h2, h3, h4, ul, ol, table, blockquote, article, section') || /^(TABLE|TBODY|TR)$/.test(c.tagName)) { end(); walk(c); end(); } else if (/^(P|DIV|BLOCKQUOTE|SECTION|ARTICLE|TD|TH|PRE|FIGCAPTION|LI)$/.test(c.tagName)) { end(); p = words(c); end(); } else { const w = d.createElement('div'); w.append(c.cloneNode(true)); p += words(w); } } };
    walk(d.body); end(); return out;
  };
  prose.addEventListener('paste', (e) => {
    if (!inText(e)) return; e.preventDefault(); const c = e.clipboardData, files = [...c.files].filter((f) => /^(image|video)\//.test(f.type));
    const html = c.getData('text/html'), text = c.getData('text/plain'); if (files.length && !text.trim()) return coming(files);
    let l = html ? tidy(html) : text.replace(/\r/g, '').split(/\n{2,}|\n/).filter((x) => x.trim()).map((x) => `<p>${esc(x.trim())}</p>`); if (!l.length) return;
    if (l.length === 1 && l[0].startsWith('<p>')) document.execCommand('insertHTML', false, l[0].slice(3, -4)); else put(l.map((x) => el(x)));
    settle(); changed();
  });
  /** Puts blocks where the cursor is: an empty line makes room, a line in the middle is cut in two. */
  const put = (nodes) => {
    let at = spot?.isConnected ? spot : prose.lastElementChild; const s = getSelection(), inside = s.rangeCount && at?.contains(s.anchorNode) && at.matches('p') && !at.matches('.isle');
    if (inside) { s.deleteFromDocument(); const r = document.createRange(); r.setStart(s.anchorNode, s.anchorOffset); r.setEnd(at, at.childNodes.length); const rest = r.cloneContents(), before = document.createRange(); before.setStart(at, 0); before.setEnd(s.anchorNode, s.anchorOffset); if (rest.textContent.trim() && before.toString().trim()) { r.deleteContents(); const p = document.createElement('p'); p.append(rest); at.after(p); } else if (!before.toString().trim() && at.previousElementSibling && rest.textContent.trim()) at = at.previousElementSibling; }
    const empty = at && at.matches('p') && !at.textContent.trim(); at.after(...nodes); if (empty) at.remove(); settle(); const end = nodes[nodes.length - 1]; if (!end.matches('.isle')) caret(end); else spot = end.nextElementSibling; return nodes;
  };
  const coming = async (files) => {
    for (const f of files) {
      const w = el('<figure class="isle busy" contenteditable="false"><div class="bar"><span></span><i></i></div></figure>'); $('span', w).textContent = f.name; put([w]);
      try { const m = know(await up(f, (p) => $('i', w).style.setProperty('--at', `${p * 100}%`))), n = isle(m.kind === 'video' ? { t: 'video', m: m.id, text: m.words, credit: m.credit } : { t: 'pic', m: m.id, text: m.words, credit: m.credit, alt: '', wide: true }); w.replaceWith(n); } catch (x) { w.remove(); say(`${f.name}: ${x.message}`); } settle(); changed();
    }
  };
  prose.addEventListener('dragover', (e) => { if ([...e.dataTransfer.types].includes('Files')) { e.preventDefault(); prose.classList.add('over-it'); } }); prose.addEventListener('dragleave', () => prose.classList.remove('over-it'));
  prose.addEventListener('drop', (e) => { prose.classList.remove('over-it'); const f = [...e.dataTransfer.files].filter((x) => /^(image|video)\//.test(x.type)); if (!f.length) { if (e.dataTransfer.files.length) e.preventDefault(); return; } e.preventDefault(); const r = document.caretRangeFromPoint?.(e.clientX, e.clientY); if (r && prose.contains(r.startContainer)) { let n = r.startContainer; while (n.parentNode !== prose && n !== prose) n = n.parentNode; if (n !== prose && n.nodeType === 1) { spot = n; if (!n.matches('.isle')) caret(n); } } coming(f); });

  /* ---------- bold, links, lists ---------- */
  const bar = $('#forms'), form = {
    bold: () => document.execCommand('bold'), italic: () => document.execCommand('italic'), list: () => document.execCommand('insertUnorderedList'), numbers: () => document.execCommand('insertOrderedList'),
    head: () => { const n = here(); document.execCommand('formatBlock', false, n?.matches('h2') ? 'p' : 'h2'); const h = here(); if (h?.matches('h2')) h.querySelectorAll('b, i, a, strong, em').forEach((x) => x.replaceWith(...x.childNodes)); },
    link: () => {
      const s = getSelection(); if (!s.rangeCount || !prose.contains(s.anchorNode)) return say('Select the words for the link first.'); const a = (s.anchorNode.nodeType === 3 ? s.anchorNode.parentElement : s.anchorNode).closest('a'); if (a) { const r = document.createRange(); r.selectNodeContents(a); s.removeAllRanges(); s.addRange(r); } if (s.isCollapsed) return say('Select the words for the link first.');
      const keep = s.getRangeAt(0).cloneRange(); $('.href', bar)?.remove(); const f = el(`<span class="href"><input aria-label="Link" placeholder="https://" value="${esc(a?.getAttribute('href') ?? '')}"><button type="button" class="btn solid">Link</button><button type="button" class="btn">${a ? 'Remove' : 'Cancel'}</button></span>`), [ok, no] = $$('button', f), i = $('input', f); bar.append(f); i.focus(); i.select();
      const back = () => { f.remove(); prose.focus({ preventScroll: true }); s.removeAllRanges(); s.addRange(keep); };
      const go = () => { let v = i.value.trim(); if (!v) return i.focus(); if (!/^(https?:|mailto:|\/|#)/i.test(v)) v = /^[^\s@]+@[^\s@]+$/.test(v) ? `mailto:${v}` : `https://${v}`; back(); document.execCommand('createLink', false, v); settle(); changed(); }; ok.onclick = go; no.onclick = () => { back(); if (a) { document.execCommand('unlink'); changed(); } }; i.onkeydown = (e) => { if (e.key === 'Enter') { e.preventDefault(); go(); } if (e.key === 'Escape') back(); };
    },
  };
  bar.addEventListener('mousedown', (e) => { if (e.target.closest('[data-f]')) e.preventDefault(); });
  bar.addEventListener('click', (e) => { const b = e.target.closest('[data-f]'); if (!b) return; if (b.dataset.f !== 'link' && !here()) caret(spot?.isConnected ? spot : prose.lastElementChild); form[b.dataset.f](); if (b.dataset.f !== 'link') { settle(); changed(); mark(); } });
  function mark() { const n = here(); if (!bar) return; const on = { bold: n && !n.matches('h2') && document.queryCommandState('bold'), italic: n && document.queryCommandState('italic'), head: n?.matches('h2'), list: n?.matches('ul'), numbers: n?.matches('ol') }; for (const b of $$('[data-f]', bar)) b.setAttribute('aria-pressed', !!on[b.dataset.f]); }

  /* ---------- pictures, galleries, videos, quotes ---------- */
  $('.adds').addEventListener('click', async (e) => {
    const b = e.target.closest('[data-add]'); if (!b) return; const k = b.dataset.add; let n;
    if (k === 'quote') n = isle({ t: 'quote', x: '', by: '' }); else { const l = await pick({ kind: k === 'video' ? 'video' : 'picture', many: k === 'gallery' }); if (!l?.length) return; l.forEach(know); const m = l[0]; n = isle(k === 'gallery' ? { t: 'gallery', title: '', i: l.map((x) => ({ m: x.id, text: x.words, credit: x.credit })) } : k === 'video' ? { t: 'video', m: m.id, text: m.words, credit: m.credit } : { t: 'pic', m: m.id, text: m.words, credit: m.credit, alt: '', wide: true }); }
    if (here() === null) getSelection().removeAllRanges(); put([n]); changed(); n.scrollIntoView({ block: 'center', behavior: 'smooth' }); (k === 'quote' ? $('textarea', n) : $('input', n)).focus({ preventScroll: true });
  });
  const step = (n, by) => { const empty = (x) => x && x.matches('p') && !x.textContent.trim(); let to = by < 0 ? n.previousElementSibling : n.nextElementSibling; while (empty(to)) to = by < 0 ? to.previousElementSibling : to.nextElementSibling; if (!to) return; if (by < 0) to.before(n); else to.after(n); settle(); for (const p of $$(':scope > p', prose)) if (empty(p) && p.previousElementSibling && !p.previousElementSibling.matches('.isle') && p.nextElementSibling) p.remove(); settle(); changed(); n.scrollIntoView({ block: 'nearest' }); };
  prose.addEventListener('click', async (e) => {
    const n = e.target.closest('.isle'); if (!n) return; const b = e.target.closest('[data-i]'), t = e.target.closest('[data-t]');
    if (t) { const li = t.closest('li'), ul = li.parentElement; if (t.dataset.t === 'back') li.previousElementSibling?.before(li); if (t.dataset.t === 'next') li.nextElementSibling?.after(li); if (t.dataset.t === 'gone') { const next = li.nextElementSibling; li.remove(); say('Picture removed.', 'Undo', () => { if (next?.isConnected) next.before(li); else ul.append(li); changed(); }); } return changed(); }
    if (!b) return; const redraw = (d) => { const x = isle(d); n.replaceWith(x); changed(); return x; }, now = () => facts(n);
    switch (b.dataset.i) {
      case 'up': return step(n, -1); case 'down': return step(n, 1);
      case 'gone': { const next = n.nextElementSibling; n.remove(); settle(); changed(); return say({ pic: 'Picture', video: 'Video', gallery: 'Gallery', quote: 'Quote' }[n.dataset.b] + ' removed.', 'Undo', () => { if (next?.isConnected) next.before(n); else prose.append(n); settle(); changed(); }); }
      case 'wide': return redraw({ ...now(), wide: n.dataset.wide !== '1' });
      case 'change': { const l = await pick({ kind: 'picture' }); if (l) { const m = know(l[0]); redraw({ ...now(), m: m.id, credit: m.credit, text: now().text || m.words }); } return; }
      case 'more': { const l = await pick({ kind: 'picture', many: true }); if (l) { l.forEach(know); const d = now(); redraw({ ...d, i: [...d.i, ...l.map((x) => ({ m: x.id, text: x.words, credit: x.credit }))] }); } return; }
      case 'cover': { const l = await pick({ kind: 'picture' }); if (l) try { know((await send(`/desk/file/${n.dataset.m}`, { poster: l[0].id })).done); redraw(now()); } catch (x) { say(x.message); } }
    }
  });

  /* ---------- topics and other people ---------- */
  const topics = $('[name=topics]'), known = $('#known'); topics.addEventListener('input', () => { const l = topics.value.split(','), w = l.at(-1).trim().toLowerCase(), has = l.slice(0, -1).map((x) => x.trim().toLowerCase()); known.replaceChildren(...(w ? A.topics.filter((t) => t.toLowerCase().startsWith(w) && t.toLowerCase() !== w && !has.includes(t.toLowerCase())).slice(0, 5) : []).map((t) => { const b = el('<button type="button"></button>'); b.textContent = t; b.onclick = () => { topics.value = [...l.slice(0, -1).map((x) => x.trim()), t].join(', ') + ', '; known.replaceChildren(); topics.focus(); changed(); }; return b; })); });
  const look = async () => { try { const r = await send(`/desk/write/${A.id}/here`, {}); note('n-who', r.who && `${r.who} has this article open too.`); if (r.rev > rev && !busy && !stuck && !$('#n-newer')) { if (dirty) return; note('n-newer', 'This article was changed somewhere else.', ['Show it', () => location.reload()]); } } catch {} };
  look(); setInterval(() => { if (!document.hidden) look(); }, 20000);
})();
