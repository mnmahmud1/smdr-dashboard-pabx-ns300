/* SMDR PABX v2: inti antarmuka (tanpa pustaka luar selain Chart.js). */
const V = document.documentElement.dataset.v;
const root = document.documentElement;
const $ = (s, e = document) => e.querySelector(s);
const $$ = (s, e = document) => [...e.querySelectorAll(s)];

// ---------- HTML aman: semua nilai otomatis di-escape ----------
class Safe { constructor(s) { this.s = s; } toString() { return this.s; } }
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const out = v => v instanceof Safe ? v.s : Array.isArray(v) ? v.map(out).join('') : v === false || v == null ? '' : esc(v);
const h = (t, ...v) => new Safe(t.reduce((a, s, i) => a + s + (i < v.length ? out(v[i]) : ''), ''));
const put = (el, x) => { el.innerHTML = out(x); return el; };
const node = x => { const d = document.createElement('template'); d.innerHTML = out(x).trim(); return d.content.firstElementChild; };
const icon = (n, c = '') => h`<svg class="i ${c}" aria-hidden="true"><use href="assets/icons.svg?v=${V}#${n}"></use></svg>`;

// ---------- Penyimpanan preferensi ----------
const pref = { get(k) { try { return localStorage.getItem('smdr.' + k); } catch { return null; } }, set(k, v) { try { localStorage.setItem('smdr.' + k, v); } catch { /* abaikan */ } } };

// ---------- Format ----------
const nf = new Intl.NumberFormat('id-ID');
const num = v => nf.format(+v || 0);
const rp = v => 'Rp ' + nf.format(Math.round(+v || 0));
const D = s => s ? new Date(String(s).replace(' ', 'T')) : null;
const fd = (s, o) => { const d = s && D(String(s).length === 10 ? s + ' 00:00:00' : s); return d ? d.toLocaleString('id-ID', o) : '–'; };
const date = s => fd(s, { day: '2-digit', month: 'short', year: 'numeric' });
const time = (s, sec) => s ? String(s).slice(11, sec ? 19 : 16) : '–';
const dt = (s, sec) => s ? `${date(s)}, ${time(s, sec)}` : '–';
const month = s => fd(String(s).slice(0, 7) + '-01', { month: 'long', year: 'numeric' });
const dur = s => { if (s == null || s === '') return '–'; s = +s; const H = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = String(s % 60).padStart(2, '0'); return H ? `${H}:${String(m).padStart(2, '0')}:${x}` : `${m}:${x}`; };
const durLong = s => { if ((+s || 0) < 60) return `${+s || 0} detik`; const t = Math.round((+s || 0) / 60), H = Math.floor(t / 60); return H ? `${num(H)} jam ${t % 60} mnt` : `${t} menit`; };
const ago = s => { const x = (Date.now() - D(s)) / 1000; if (x < 60) return 'baru saja'; if (x < 3600) return Math.floor(x / 60) + ' menit lalu'; if (x < 86400) return Math.floor(x / 3600) + ' jam lalu'; if (x < 86400 * 30) return Math.floor(x / 86400) + ' hari lalu'; return date(s); };
const size = b => b > 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
const updated = r => r.updated_at ? h`<span class="nowrap" title="${dt(r.updated_at, 1)}">${ago(r.updated_at)}</span><small>${r.updated_by || 'sistem'}</small>` : '–';
const DIR = { internal: ['Internal', '--s1'], in: ['Masuk', '--s2'], out: ['Keluar', '--s3'] };
const CAT = { lokal: 'Lokal', sljj: 'Interlokal', seluler: 'Seluler', sli: 'SLI', layanan: 'Layanan', lain: 'Lainnya' };
const dir = d => h`<span class="dirc"><i style="background:var(${DIR[d][1]})"></i>${DIR[d][0]}</span>`;
const MARK = { blokir: ['Blokir', 'bad', 'stop'], rute: ['Rute', 'info', 'swap'], kontak: ['Kontak', '', 'mark'] };
const markOf = r => r.mark_label || r.label ? h`<small class="nowrap"><span class="badge ${MARK[r.mark_purpose || 'kontak'][1]}">${icon(MARK[r.mark_purpose || 'kontak'][2])}${r.mark_label || r.label}</span></small>` : '';
// Nomor lawan bicara. PABX kadang tidak mencatatnya, jadi tampilkan penyebabnya, bukan sekadar kosong.
const numText = r => r.number ? r.number + (+r.number_cut ? '…' : '') : r.mark_number || 'Tidak tercatat';
const whyNo = r => r.direction === 'out' ? 'Nomor tujuan kosong di data PABX' : r.label ? 'PABX hanya mencatat nama tandanya' : r.raw_line === null ? 'Kosong di database lama' : +r.missed && +r.ring_sec <= 3 ? 'Ditutup sebelum nomor terbaca' : look?.co_nocid?.[r.co] ? `CO ${r.co} tidak meneruskan nomor` : 'Kosong di data PABX';
const numCell = r => h`${r.number ? h`<span class="num">${numText(r)}</span>` : r.mark_number ? h`<span class="num">${r.mark_number}</span><small>dari daftar speed dial</small>` : h`<span class="muted nowrap">Tidak tercatat</span><small style="min-width:165px">${whyNo(r)}</small>`}${markOf(r)}${r.category && r.number ? h`<small>${CAT[r.category]}</small>` : ''}`;
const coMark = c => { const d = look?.co_down?.[c]; return d ? h`${c} <span class="badge ${d.status === 'trouble' ? 'bad' : 'warn'}" title="Saat ini ${d.status}: ${d.status_note}">${icon(d.status === 'maintenance' ? 'cog' : 'warn')}</span>` : c || '–'; };
const badge = (t, c = '', i) => h`<span class="badge ${c}">${i ? icon(i) : ''}${t}</span>`;
const callStatus = r => +r.missed ? badge('Tak terjawab', 'bad', 'missed') : r.cd === 'TR' ? badge('Transfer', 'info', 'swap') : '';

// ---------- API ----------
let me = null, nav = 'init-' + Math.random().toString(36).slice(2, 10);
class ApiErr extends Error { constructor(d, s) { super(d.error || 'Terjadi kesalahan'); Object.assign(this, d); this.status = s; } }
async function req(url, opt = {}) {
  try { return await fetch(url, { credentials: 'same-origin', cache: 'no-store', ...opt }); }
  catch (e) { if (e.name === 'AbortError') throw e; throw new ApiErr({ error: 'Server tidak dapat dihubungi. Periksa koneksi atau Apache di XAMPP.', code: 'network' }, 0); }
}
async function parse(r) {
  let j;
  try { j = await r.json(); } catch (e) { if (e.name === 'AbortError') throw e; throw new ApiErr({ error: `Jawaban server tidak dikenali (HTTP ${r.status}).` }, r.status); }
  if (!j.ok) {
    const e = new ApiErr(j, r.status);
    if (e.code === 'unauthenticated' && me) { stopTick(); me = null; showLogin('Sesi Anda berakhir. Silakan masuk kembali.'); }
    if (e.code === 'must_change_password' && me) { me.user.must_change_password = true; forcePassword(); }
    throw e;
  }
  return j.data;
}
const qs = o => new URLSearchParams(Object.entries(o).filter(([, v]) => v !== '' && v != null)).toString();
const get = async (r, p = {}, signal) => parse(await req(`api.php?${qs({ r, ...p })}`, { headers: { 'X-Nav': nav }, signal }));
const post = async (r, d = {}, opt = {}) => parse(await req(`api.php?r=${r}`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Csrf': me?.csrf || '', 'X-Nav': nav, ...opt.headers }, body: JSON.stringify(d), keepalive: !!opt.keepalive }));
const upload = async (r, file) => { const f = new FormData(); f.append('file', file); return parse(await req(`api.php?r=${r}`, { method: 'POST', headers: { 'X-Csrf': me.csrf, 'X-Nav': nav }, body: f })); };
async function download(r, p = {}) {
  const x = await req(`api.php?${qs({ r, ...p })}`, { headers: { 'X-Nav': nav } });
  if ((x.headers.get('content-type') || '').includes('application/json')) return parse(x);
  const a = document.createElement('a');
  a.href = URL.createObjectURL(await x.blob());
  a.download = /filename="([^"]+)"/.exec(x.headers.get('content-disposition') || '')?.[1] || 'unduhan';
  document.body.append(a); a.click(); a.remove();
  setTimeout(() => URL.revokeObjectURL(a.href), 30000);
}
const can = (m, a = 'read') => !!me?.perms?.[m]?.includes(a);

// ---------- Notifikasi & lapisan ----------
function toast(msg, type = 'good', title) {
  const el = node(h`<div class="toast ${type}">${icon(type === 'good' ? 'ok' : type === 'bad' ? 'warn' : 'info')}<div>${title ? h`<b>${title}</b><br>` : ''}${msg}</div><button class="ib s" aria-label="Tutup">${icon('x', 's')}</button></div>`);
  $('button', el).onclick = () => el.remove();
  $('#toasts').append(el);
  setTimeout(() => el.remove(), type === 'bad' ? 9000 : 5000);
}
const fail = e => { if (e.name !== 'AbortError' && !['unauthenticated', 'must_change_password'].includes(e.code)) toast(e.message, 'bad'); };
const layerHost = () => document.fullscreenElement && document.fullscreenElement !== root ? document.fullscreenElement : $('#layers');

let popEl = null;
function closePop() { popEl?.remove(); popEl = null; document.removeEventListener('pointerdown', popOut, true); }
function popOut(e) { if (popEl && !popEl.contains(e.target) && !popEl.anchor.contains(e.target)) closePop(); }
document.addEventListener('keydown', e => { if (e.key === 'Escape' && popEl) { popEl.anchor.focus?.(); closePop(); e.stopImmediatePropagation(); } }, true);
function pop(anchor, content) {
  if (popEl?.anchor === anchor) { closePop(); return null; }
  closePop();
  const el = node(h`<div class="pop">${content}</div>`);
  el.anchor = anchor; popEl = el;
  layerHost().append(el);
  const a = anchor.getBoundingClientRect(), b = el.getBoundingClientRect();
  el.style.left = Math.max(8, Math.min(a.right - b.width, innerWidth - b.width - 8)) + 'px';
  const below = a.bottom + 6 + b.height <= innerHeight;
  el.style.top = Math.max(8, below ? a.bottom + 6 : a.top > b.height + 12 ? a.top - b.height - 6 : innerHeight - b.height - 8) + 'px';
  setTimeout(() => document.addEventListener('pointerdown', popOut, true));
  return el;
}
/** Dialog; mengembalikan {el, close}. */
function modal({ title, sub, body, foot, wide, slide, onclose, locked }) {
  const back = document.activeElement;
  const el = node(h`<div class="modal ${slide ? 'slide' : ''}"><div class="dlg ${wide ? 'w' : ''}" role="dialog" aria-modal="true" aria-label="${title}"><header><div style="flex:1"><h2>${title}</h2>${sub ? h`<p>${sub}</p>` : ''}</div>${locked ? '' : h`<button class="ib" data-x aria-label="Tutup">${icon('x')}</button>`}</header><div class="c">${body}</div>${foot ? h`<footer>${foot}</footer>` : ''}</div></div>`);
  let open = true;
  const close = r => { if (!open) return; open = false; el.remove(); document.removeEventListener('keydown', key, true); onclose?.(r); back?.focus?.(); };
  const key = e => {
    if ($$('.modal').at(-1) !== el) return;
    if (e.key === 'Escape' && !locked && !popEl) { e.stopPropagation(); close(); }
    if (e.key === 'Tab') {
      const f = $$('button,a[href],input,select,textarea', el).filter(x => !x.disabled && x.offsetParent); if (!f.length) return;
      if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f.at(-1).focus(); }
      else if (!e.shiftKey && document.activeElement === f.at(-1)) { e.preventDefault(); f[0].focus(); }
    }
  };
  document.addEventListener('keydown', key, true);
  el._close = close;
  if (!locked) { el.addEventListener('pointerdown', e => { if (e.target === el) close(); }); $$('[data-x]', el).forEach(b => b.onclick = () => close()); }
  layerHost().append(el);
  ($('.c input:not([type=hidden]),.c select,.c textarea', el) || $('footer button', el) || $('button', el))?.focus();
  return { el, close };
}
/** Konfirmasi; dengan opsi password untuk tindakan berisiko. */
function confirm({ title, text, ok = 'Ya, lanjutkan', danger, password, typed, run }) {
  return new Promise(res => {
    let result = null;
    const m = modal({
      title, body: h`<p style="color:var(--ink2);margin-bottom:14px">${text}</p>${typed ? h`<label class="fld"><span>Ketik <b>${typed}</b> untuk melanjutkan</span><input class="in" name="typed" autocomplete="off"></label>` : ''}${password ? h`<label class="fld"><span>Password Anda</span><input class="in" type="password" name="pw" autocomplete="current-password"><small class="e" data-e></small></label>` : ''}`,
      foot: h`<span style="flex:1"></span><button class="btn" data-x>Batal</button><button class="btn ${danger ? 'danger' : 'primary'}" data-ok>${ok}</button>`, onclose: () => res(result),
    });
    const b = $('[data-ok]', m.el);
    b.onclick = async () => {
      if (typed && $('[name=typed]', m.el).value.trim() !== typed) { $('[name=typed]', m.el).classList.add('err'); return; }
      b.disabled = true;
      try { result = run ? (await run($('[name=pw]', m.el)?.value)) ?? true : true; m.close(); }
      catch (e) { b.disabled = false; if (e.fields?.confirm_password) $('[data-e]', m.el).textContent = e.message; else fail(e); }
    };
    m.el.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); b.click(); } });
  });
}

// ---------- Draf otomatis ----------
/** Menyimpan isian ke server setiap berhenti mengetik; status ditulis ke elemen `el`. */
function autosave(key, el, collectFn) {
  let t = null, dirty = false, dead = false, off = false, seq = 0;
  const show = (x, e) => { if (el) { el.className = 'saved' + (e ? ' e' : ''); put(el, x); } };
  const flush = async keep => {
    clearTimeout(t); if (!dirty || dead || !me) return;
    dirty = false; const s = ++seq, data = collectFn();
    if (!keep) show(h`<span class="spinner s"></span>Menyimpan draf…`);
    try {
      // keepalive dibatasi 64 KB oleh browser
      const r = await post('drafts.save', { key, data }, { keepalive: keep && JSON.stringify(data).length < 60000, headers: { 'X-Background': '1' } });
      if (s === seq && !dead) show(h`${icon('ok', 's')}Draf tersimpan otomatis ${time(r.updated_at, 1)}`);
    } catch (e) {
      if (dead) return;
      if (e.code === 'draft_too_big') { off = true; show('Teks terlalu besar untuk draf otomatis. Simpan sebelum menutup halaman.', 1); }
      else { dirty = true; show('Draf belum tersimpan, akan dicoba lagi.', 1); clearTimeout(t); t = setTimeout(flush, 8000); }
    }
  };
  const hide = () => flush(true);
  addEventListener('pagehide', hide);
  return {
    touch() { if (dead || off) return; dirty = true; clearTimeout(t); t = setTimeout(flush, 900); },
    show, flush,
    async load() { try { return (await get('drafts.get', { key })).draft; } catch { return null; } },
    async discard() { clearTimeout(t); dirty = false; seq++; try { await post('drafts.delete', { key }); } catch { /* abaikan */ } show(''); },
    stop(save = true) { if (save) flush(true); dead = true; clearTimeout(t); removeEventListener('pagehide', hide); },
  };
}

// ---------- Formulir geser ----------
/** fields: {name,label,type,required,options,help,wide,max,placeholder} */
function fieldHtml(f, v) {
  const id = 'f_' + f.name;
  if (f.type === 'html') return h`<div class="w">${f.html}</div>`;
  if (f.type === 'toggle') return h`<label class="tog ${f.wide ? 'w' : ''}"><input type="checkbox" name="${f.name}" ${+v ? 'checked' : ''}><span>${f.label}</span></label>`;
  const at = new Safe(`class="in ${esc(f.cls || '')}" id="${id}" name="${esc(f.name)}" placeholder="${esc(f.placeholder || '')}" ${f.max ? `maxlength="${+f.max}"` : ''} ${f.attrs || ''}`);
  const c = f.type === 'select' ? h`<select ${at}>${f.required && v ? '' : h`<option value="">${f.placeholder || 'Pilih…'}</option>`}${f.options.map(([k, l]) => h`<option value="${k}" ${String(v ?? '') === String(k) ? 'selected' : ''}>${l}</option>`)}</select>`
    : f.type === 'textarea' ? h`<textarea ${at} rows="${f.rows || 3}">${v}</textarea>`
      : h`<input ${at} type="${f.type || 'text'}" value="${f.type === 'password' ? '' : v}" ${f.type === 'password' ? 'autocomplete=new-password' : f.attrs ? '' : 'autocomplete=off'} ${f.list ? h`list="${id}_l"` : ''}>${f.list ? h`<datalist id="${id}_l">${f.list.map(x => h`<option value="${x}">`)}</datalist>` : ''}`;
  return h`<label class="fld ${f.wide ? 'w' : ''}"><span>${f.label}${f.required ? h` <em>*</em>` : ''}</span>${c}${f.help ? h`<small>${f.help}</small>` : ''}<small class="e" data-err="${f.name}"></small></label>`;
}
const collect = form => { const o = {}; $$('[name]', form).forEach(i => o[i.name] = i.type === 'checkbox' ? (i.checked ? '1' : '0') : i.value); return o; };
const showErrors = (form, fields = {}) => { $$('[data-err]', form).forEach(e => { const m = fields[e.dataset.err]; e.textContent = m || ''; $(`[name="${e.dataset.err}"]`, form)?.classList.toggle('err', !!m); }); };
async function form(o) {
  const { title, sub, fields, data = {}, draft, route, extra, onsaved, ok = 'Simpan', setup } = o;
  const key = draft && `${draft}:${data.id || 'baru'}`;
  const d = key ? await get('drafts.get', { key }).then(r => r.draft).catch(() => null) : null;
  const cur = d ? { ...data, ...d.data } : data;
  const base = d?.data._base || data.updated_at;
  let as = null;
  const m = modal({
    title, slide: true, sub: data.updated_at ? `Terakhir diubah ${dt(data.updated_at, 1)} oleh ${data.updated_by || 'sistem'}` : sub,
    body: h`${d ? h`<div class="note">${icon('clock')}<div>Isian yang belum disimpan dari <b>${dt(d.updated_at)}</b> telah dipulihkan.</div><button class="btn s" data-drop>Buang</button></div>` : ''}<form class="form2" novalidate>${fields.map(f => fieldHtml(f, cur[f.name] ?? f.value ?? ''))}<button hidden></button></form>`,
    foot: h`<span class="saved" data-s style="flex:1"></span><button class="btn" data-x>Tutup</button><button class="btn primary" data-ok>${ok}</button>`,
    onclose: saved => as?.stop(saved !== true),
  });
  const f = $('form', m.el), b = $('[data-ok]', m.el);
  if (key) as = autosave(key, $('[data-s]', m.el), () => { const x = collect(f); for (const k in x) if (/password$/i.test(k) && k !== 'must_change_password') delete x[k]; return { ...x, ...extra?.(f), _base: base }; });
  f.addEventListener('input', () => as?.touch());
  f.addEventListener('change', () => as?.touch());
  setup?.(f, cur);
  if (d) $('[data-drop]', m.el).onclick = async () => { await as.discard(); m.close(true); form(o); };
  const save = async () => {
    if (b.disabled) return;
    b.disabled = true; showErrors(f);
    try {
      const r = await post(route, { ...collect(f), ...extra?.(f), id: data.id || 0, _updated_at: data.id ? base : undefined });
      if (as) await as.discard();
      m.close(true); toast(r.updated_at ? `Perubahan tersimpan pukul ${time(r.updated_at, 1)}.` : 'Perubahan tersimpan.'); onsaved?.(r);
    } catch (e) { b.disabled = false; if (e.fields) showErrors(f, e.fields); if (!e.fields || !Object.keys(e.fields).some(k => $(`[data-err="${k}"]`, f))) fail(e); }
  };
  b.onclick = save; f.onsubmit = e => { e.preventDefault(); save(); };
  return m;
}

// ---------- Lazy loading ----------
const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { io.unobserve(e.target); e.target._lazy?.(); } }), { rootMargin: '160px' });
function lazy(el, fn) { el._lazy = fn; io.observe(el); }
const skRows = (n, c) => Array.from({ length: n }, () => h`<tr>${Array.from({ length: c }, (_, i) => h`<td><span class="sk" style="width:${[70, 45, 85, 55, 65][(i + n) % 5]}%"></span></td>`)}</tr>`);

// ---------- Tabel: cari, filter, urut, 10/20/50/100, halaman ----------
/** o: { route | rows, params, cols:[{k,l,f,sort,r}], filters:[{k,l,type,options,test}], search, acts, on, exports, bulk, tools, empty, rowClass } */
function table(host, o) {
  const st = { q: '', page: 1, per: +(pref.get('per') || o.per || 10), sort: '', dir: '', f: { ...o.initial } };
  let ctl = null, rows = [], total = 0, pages = 1, local = o.rows, first = true;
  const bulks = [].concat(o.bulk || []); o.bulk = bulks.length > 0;
  const sel = new Set(), nCol = o.cols.length + (o.acts ? 1 : 0) + (o.bulk ? 1 : 0);
  const opts = f => typeof f.options === 'function' ? f.options() : f.options || [];
  put(host, h`<div class="tb" data-tb><div class="srch">${icon('search', 's')}<input class="in" type="search" placeholder="${o.search || 'Cari…'}" aria-label="Cari"></div>${bulks.map((b, i) => h`<button class="btn ${b.cls || 'danger'} s" data-bulk="${i}" hidden></button>`)}<span class="sp"></span>${o.filters?.length ? h`<button class="btn s" data-filter>${icon('filter', 's')}Filter<span class="badge info" data-fc hidden></span></button>` : ''}${o.exports ? h`<button class="btn s" data-exp>${icon('download', 's')}Ekspor</button>` : ''}<button class="ib s" data-reload title="Muat ulang" aria-label="Muat ulang">${icon('refresh', 's')}</button></div><div class="chips" data-chips hidden></div>
  <div class="tw"><table class="t"><thead><tr>${o.bulk ? h`<th style="width:1%"><input type="checkbox" class="ck" data-all aria-label="Pilih semua di halaman ini"></th>` : ''}${o.cols.map(c => h`<th class="${c.r ? 'r' : ''}">${c.sort ? h`<button data-sort="${c.k}">${c.l}${icon('sort', 's')}</button>` : c.l}</th>`)}${o.acts ? h`<th></th>` : ''}</tr></thead><tbody>${skRows(5, nCol)}</tbody></table></div>
  <div class="tf"><span data-info class="muted">Memuat…</span><span class="sp"></span><label class="nowrap muted">Tampilkan <select class="in" data-per aria-label="Jumlah baris per halaman">${[10, 20, 50, 100].map(n => h`<option ${n === st.per ? 'selected' : ''}>${n}</option>`)}</select></label><span class="pager" data-pager></span></div>`);
  const body = $('tbody', host), info = $('[data-info]', host), tw = $('.tw', host);

  const localPage = () => {
    let r = local;
    if (st.q) { const w = st.q.toLowerCase().split(/\s+/); r = r.filter(x => { const s = (o.text ? o.text(x) : Object.values(x).join(' ')).toLowerCase(); return w.every(y => s.includes(y)); }); }
    for (const f of o.filters || []) if (st.f[f.k]) r = r.filter(x => f.test ? f.test(x, st.f[f.k]) : String(x[f.k] ?? '') === st.f[f.k]);
    if (st.sort) { const s = st.dir === 'desc' ? -1 : 1; r = [...r].sort((a, b) => { const x = a[st.sort] ?? '', y = b[st.sort] ?? ''; return (typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y), 'id', { numeric: true })) * s; }); }
    const p = Math.max(1, Math.ceil(r.length / st.per)); st.page = Math.min(st.page, p);
    return { rows: r.slice((st.page - 1) * st.per, st.page * st.per), total: r.length, page: st.page, pages: p };
  };
  const load = async () => {
    let d;
    if (local) d = localPage();
    else {
      ctl?.abort(); ctl = new AbortController();
      if (!first) tw.classList.add('loading');
      try { d = await get(o.route, { ...o.params, ...st.f, q: st.q, page: st.page, per: st.per, sort: st.sort, dir: st.dir }, ctl.signal); }
      catch (e) { if (e.name === 'AbortError') return; tw.classList.remove('loading'); put(body, h`<tr><td colspan="${nCol}"><div class="empty">${icon('warn')}<b>Data gagal dimuat</b>${e.message}</div></td></tr>`); put(info, ''); return; }
      tw.classList.remove('loading');
    }
    first = false; ({ rows, total, pages } = d); st.page = d.page; o.onload?.(d); draw();
  };
  const draw = () => {
    if (!rows.length) { const f = st.q || Object.values(st.f).some(Boolean); put(body, h`<tr><td colspan="${nCol}"><div class="empty">${icon(f ? 'search' : 'table')}<b>${f ? 'Tidak ada yang cocok' : o.empty?.[0] || 'Belum ada data'}</b>${f ? 'Ubah kata pencarian atau filter.' : o.empty?.[1] || ''}</div></td></tr>`); }
    else put(body, rows.map((r, i) => h`<tr data-i="${i}" class="${o.rowClass?.(r) || ''}">${o.bulk ? h`<td class="keep"><input type="checkbox" class="ck" data-ck="${r.id}" ${sel.has(+r.id) ? 'checked' : ''} aria-label="Pilih baris"></td>` : ''}${o.cols.map(c => h`<td class="${c.r ? 'r num' : ''} ${c.cls || ''}">${c.f ? c.f(r) : r[c.k] ?? '–'}</td>`)}${o.acts ? h`<td class="act keep">${o.acts(r)}</td>` : ''}</tr>`));
    const a = total ? (st.page - 1) * st.per + 1 : 0;
    info.textContent = total ? `Menampilkan ${num(a)}–${num(Math.min(a + st.per - 1, total))} dari ${num(total)} data` : '0 data';
    const ps = []; for (let i = 1; i <= pages; i++) if (i === 1 || i === pages || Math.abs(i - st.page) <= 1) ps.push(i); else if (ps.at(-1) !== '…') ps.push('…');
    const pg = $('[data-pager]', host); pg.hidden = pages < 2;
    put(pg, h`<button data-p="${st.page - 1}" ${st.page < 2 ? 'disabled' : ''} aria-label="Sebelumnya">${icon('left', 's')}</button>${ps.map(p => p === '…' ? h`<button disabled>…</button>` : h`<button data-p="${p}" class="${p === st.page ? 'on' : ''}" ${p === st.page ? 'aria-current=page' : ''}>${num(p)}</button>`)}<button data-p="${st.page + 1}" ${st.page >= pages ? 'disabled' : ''} aria-label="Berikutnya">${icon('right', 's')}</button>`);
    $$('[data-sort]', host).forEach(b => { const on = b.dataset.sort === st.sort; b.classList.toggle('on', on); $('use', b).setAttribute('href', `assets/icons.svg?v=${V}#${on ? (st.dir === 'desc' ? 'down' : 'up') : 'sort'}`); });
    const act = (o.filters || []).filter(f => st.f[f.k]);
    const fc = $('[data-fc]', host); if (fc) { fc.hidden = !act.length; fc.textContent = act.length; }
    const ch = $('[data-chips]', host); ch.hidden = !act.length;
    put(ch, h`<span class="muted">Filter aktif:</span>${act.map(f => h`<span class="chip">${f.l}: ${f.type === 'date' ? date(st.f[f.k]) : opts(f).find(x => String(x[0]) === String(st.f[f.k]))?.[1] ?? st.f[f.k]}<button data-unf="${f.k}" aria-label="Hapus filter ${f.l}">${icon('x', 's')}</button></span>`)}<button class="btn ghost s" data-unf="*">Hapus semua</button>`);
    drawSel();
  };
  const drawSel = () => { if (!o.bulk) return; $$('[data-bulk]', host).forEach((b, i) => { b.hidden = !sel.size; put(b, h`${icon(bulks[i].icon || 'trash', 's')}${bulks[i].label} (${sel.size})`); }); $('[data-all]', host).checked = rows.length > 0 && rows.every(r => sel.has(+r.id)); };
  let t;
  $('.srch input', host).oninput = e => { clearTimeout(t); t = setTimeout(() => { st.q = e.target.value.trim(); st.page = 1; load(); }, local ? 120 : 300); };
  $('[data-per]', host).onchange = e => { st.per = +e.target.value; pref.set('per', st.per); st.page = 1; load(); };
  host.onclick = async e => {
    const b = e.target.closest('button,input,a'); if (!b || !host.contains(b)) return; const s = b.dataset;
    if (s.p) { st.page = +s.p; load(); }
    else if (s.sort) { if (st.sort !== s.sort) { st.sort = s.sort; st.dir = 'asc'; } else if (st.dir === 'asc') st.dir = 'desc'; else st.sort = st.dir = ''; load(); }
    else if ('reload' in s) o.reload ? o.reload() : load();
    else if (s.unf) { if (s.unf === '*') st.f = {}; else delete st.f[s.unf]; st.page = 1; o.onfilter?.(st.f); load(); }
    else if ('filter' in s) filterPop(b);
    else if ('exp' in s) {
      const p = pop(b, h`<button class="mi" data-fmt="xlsx">${icon('table', 's')}Excel (.xlsx)</button><button class="mi" data-fmt="csv">${icon('report', 's')}CSV (.csv)</button><div class="pad small muted">Mengikuti pencarian dan filter yang aktif.</div>`);
      if (p) p.onclick = ev => { const x = ev.target.closest('[data-fmt]'); if (!x) return; closePop(); toast('Menyiapkan berkas…', 'info'); download(o.exports, { ...o.params, ...st.f, q: st.q, sort: st.sort, dir: st.dir, fmt: x.dataset.fmt }).catch(fail); };
    }
    else if (s.ck) { b.checked ? sel.add(+s.ck) : sel.delete(+s.ck); drawSel(); }
    else if ('all' in s) { rows.forEach(r => b.checked ? sel.add(+r.id) : sel.delete(+r.id)); draw(); }
    else if ('bulk' in s) { if (await bulks[+s.bulk].run([...sel])) { sel.clear(); load(); } }
    else if (s.act) { const i = b.closest('tr')?.dataset.i; o.on?.[s.act]?.(rows[i], b); }
  };
  const filterPop = b => {
    const p = pop(b, h`<div class="pad" style="width:280px">${o.filters.map(f => h`<label class="fld" style="margin-bottom:11px"><span>${f.l}</span>${f.type === 'date' ? h`<input class="in" type="date" name="${f.k}" value="${st.f[f.k]}">` : h`<select class="in" name="${f.k}"><option value="">Semua</option>${opts(f).map(([k, l]) => h`<option value="${k}" ${String(k) === String(st.f[f.k] ?? '') ? 'selected' : ''}>${l}</option>`)}</select>`}</label>`)}</div>`);
    if (p) p.onchange = e => { st.f[e.target.name] = e.target.value; if (!e.target.value) delete st.f[e.target.name]; st.page = 1; o.onfilter?.(st.f); load(); };
  };
  if (local) load(); else lazy(host, load);
  return { load, rows: r => { local = r; load(); }, filter: (k, v) => { if (v) st.f[k] = v; else delete st.f[k]; st.page = 1; load(); } };
}

// ---------- Grafik ----------
let chartLib;
const needChart = () => chartLib ??= new Promise((ok, no) => { const s = document.createElement('script'); s.src = `assets/vendor/chart.min.js?v=${V}`; s.onload = () => ok(window.Chart); s.onerror = () => { chartLib = null; no(new Error('Pustaka grafik gagal dimuat.')); }; document.head.append(s); });
const charts = new Set();
const css = (el, n) => getComputedStyle(el).getPropertyValue(n).trim();
/** cfg: {type:'bar'|'hbar', labels, series:[{label,color:'--s1',data}], fmt, tip, title, print} */
async function chart(host, cfg) {
  const [C] = await Promise.all([needChart(), document.fonts?.load?.('12px Inter').catch(() => {})]); if (!host.isConnected) return;
  const c = document.createElement('canvas'); c.setAttribute('role', 'img'); c.setAttribute('aria-label', cfg.alt || 'Grafik, data lengkapnya tersedia lewat tombol tabel'); host.replaceChildren(c);
  const hb = cfg.type === 'hbar', fmt = cfg.fmt || num, single = cfg.series.length === 1;
  const make = () => {
    const ink = css(host, '--ink3'), ink2 = css(host, '--ink2'), grid = css(host, '--grid'), surf = css(host, '--card');
    // Sudut bulat hanya di ujung data; segmen tumpukan dipisah garis setipis latar.
    const top = x => { if (x.type !== 'data') return 0; const s = x.chart.data.datasets; for (let i = s.length - 1; i > x.datasetIndex; i--) if (+s[i].data[x.dataIndex]) return 0; return hb ? { topRight: 4, bottomRight: 4 } : { topLeft: 4, topRight: 4 }; };
    return new C(c, {
      type: 'bar',
      data: { labels: cfg.labels, datasets: cfg.series.map(s => ({ label: s.label, data: s.data.map(Number), backgroundColor: css(host, s.color), borderColor: surf, borderWidth: single ? 0 : hb ? { right: 2 } : { top: 2 }, borderSkipped: false, borderRadius: top, maxBarThickness: 22, categoryPercentage: .82, barPercentage: .9 })) },
      options: {
        indexAxis: hb ? 'y' : 'x', responsive: true, maintainAspectRatio: false, animation: cfg.print ? false : { duration: 350 }, interaction: { mode: 'index', axis: hb ? 'y' : 'x', intersect: false }, layout: { padding: hb && single ? { right: 72 } : { top: 6 } },
        scales: {
          [hb ? 'x' : 'y']: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: grid }, display: !(hb && single), ticks: { color: ink, precision: 0, maxTicksLimit: 6, callback: v => num(v), font: { family: 'Inter', size: 11 } } },
          [hb ? 'y' : 'x']: { stacked: true, border: { color: grid }, grid: { display: false }, ticks: { color: ink2, autoSkip: !hb, maxRotation: 0, autoSkipPadding: 10, font: { family: 'Inter', size: cfg.print ? 9.5 : 11.5 } } },
        },
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#18181b', titleColor: '#fff', bodyColor: '#e4e4e7', footerColor: '#e4e4e7', padding: 10, cornerRadius: 8, boxPadding: 4, usePointStyle: true, callbacks: { title: x => cfg.title ? cfg.title(x[0].dataIndex) : x[0].label, label: x => ` ${x.dataset.label}: ${fmt(x.raw)}`, footer: x => cfg.tip?.(x[0].dataIndex) || (single ? '' : `Total: ${fmt(x.reduce((a, b) => a + b.raw, 0))}`) } },
        },
      },
      plugins: hb && single ? [{ id: 'ends', afterDatasetsDraw(ch) { const x = ch.ctx; x.save(); x.fillStyle = ink2; x.font = `600 ${cfg.print ? 10 : 12}px Inter`; x.textBaseline = 'middle'; ch.getDatasetMeta(0).data.forEach((b, i) => x.fillText(fmt(ch.data.datasets[0].data[i]), b.x + 7, b.y)); x.restore(); } }] : [],
    });
  };
  const it = { host, ch: make(), redo() { it.ch.destroy(); it.ch = make(); } };
  charts.add(it); return it;
}
const redoCharts = () => charts.forEach(i => { if (!i.host.isConnected) { i.ch.destroy(); charts.delete(i); } else i.redo(); });
/** Kartu grafik: dimuat saat terlihat, punya tombol tabel dan layar penuh. draw(data) -> {cfg|html, table:{head,rows}} */
function chartCard({ title, sub, load, draw, tall }) {
  const el = node(h`<section class="card"><header><h3>${title}${sub ? h`<small>${sub}</small>` : ''}</h3><button class="ib s" data-t title="Lihat sebagai tabel" aria-label="Lihat ${title} sebagai tabel">${icon('table', 's')}</button><button class="ib s" data-f title="Layar penuh" aria-label="Layar penuh: ${title}">${icon('expand', 's')}</button></header><div class="body"><div data-v><span class="sk" style="height:${tall ? 330 : 270}px"></span></div><div data-tab hidden class="tw"></div></div></section>`);
  const v = $('[data-v]', el), tab = $('[data-tab]', el);
  $('[data-f]', el).onclick = () => full(el);
  $('[data-t]', el).onclick = () => { tab.hidden = !tab.hidden; v.hidden = !tab.hidden; if (tab.hidden) redoCharts(); };
  lazy(el, async () => {
    try {
      const d = await load(), r = draw(d); if (!el.isConnected) return;
      if (!r) { put(v, h`<div class="empty">${icon('chart')}<b>Belum ada data</b>Tidak ada panggilan pada rentang ini.</div>`); put(tab, h`<div class="empty">Belum ada data.</div>`); return; }
      put(tab, h`<table class="t"><thead><tr>${r.table.head.map((x, i) => h`<th class="${i ? 'r' : ''}">${x}</th>`)}</tr></thead><tbody>${r.table.rows.map(x => h`<tr>${x.map((y, i) => h`<td class="${i ? 'r num' : ''}">${y}</td>`)}</tr>`)}</tbody></table>`);
      if (r.html) put(v, r.html); else { put(v, h`${r.cfg.series.length > 1 ? h`<div class="legend">${r.cfg.series.map(s => h`<span><i style="background:var(${s.color})"></i>${s.label}</span>`)}</div>` : ''}<div class="plot ${tall ? 'tall' : ''}"></div>`); await chart($('.plot', v), r.cfg); }
    } catch (e) { if (e.name !== 'AbortError') put(v, h`<div class="empty">${icon('warn')}<b>Gagal dimuat</b>${e.message}</div>`); }
  });
  return el;
}

// ---------- Layar penuh & tema ----------
const full = async (el = root) => { try { if (document.fullscreenElement) { const same = document.fullscreenElement === el; await document.exitFullscreen(); if (same) return; } await el.requestFullscreen(); } catch { toast('Browser ini tidak mengizinkan layar penuh.', 'bad'); } };
document.addEventListener('fullscreenchange', () => {
  closePop();
  const f = document.fullscreenElement;
  $$('[data-full] use,[data-fs] use').forEach(u => u.setAttribute('href', `assets/icons.svg?v=${V}#${f ? 'shrink' : 'expand'}`));
  (f && f !== root ? f : document.body).append($('#toasts'));
});
function setTheme(t) { pref.set('theme', t); root.dataset.theme = t === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : t; redoCharts(); }
matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => { if ((pref.get('theme') || 'system') === 'system') setTheme('system'); });

// ---------- Navigasi ----------
const MENU = [
  ['', [['dashboard', 'Dashboard', 'home']]],
  ['Data Panggilan', [['import', 'Impor SMDR', 'import'], ['calls', 'Riwayat Panggilan', 'phone']]],
  ['Analitik', [['stats', 'Statistik', 'chart'], ['reports', 'Laporan', 'report']]],
  ['Data Master', [['employees', 'Daftar Karyawan', 'users'], ['lines', 'Saluran CO', 'lines'], ['speeddial', 'Speed Dial & Marking', 'mark'], ['tariffs', 'Tarif Telepon', 'money']]],
  ['Keamanan', [['audit', 'Audit Trail', 'audit'], ['access', 'Akses & Perangkat', 'device'], ['anomalies', 'Deteksi Anomali', 'shield']]],
  ['Sistem', [['users', 'Pengguna', 'user'], ['roles', 'Hak Akses', 'key'], ['backup', 'Backup & Restore', 'backup'], ['trash', 'Recycle Bin', 'trash'], ['settings', 'Pengaturan', 'cog']]],
];
let look = null, cleanup = null, navSeq = 0;
const lookups = async force => { if (!look || force) look = await get('lookups'); return look; };
const go = (p, q) => { location.hash = '#/' + p + (q ? '?' + qs(q) : ''); };
const leave = () => { try { cleanup?.(); } catch { /* abaikan */ } cleanup = null; };

async function route() {
  if (!me) return;
  const [p, q] = location.hash.replace(/^#\/?/, '').split('?');
  const all = MENU.flatMap(g => g[1]);
  const it = all.find(x => x[0] === p && can(x[0])) || all.find(x => can(x[0]));
  const main = $('.main'); if (!main) return;
  document.body.classList.remove('navopen'); closePop(); $$('.modal').forEach(m => m._close?.());
  if (!it) { put(main, h`<div class="page"><div class="card empty">${icon('lock')}<b>Belum ada hak akses</b>Hubungi administrator.</div></div>`); return; }
  if (it[0] !== p) history.replaceState(null, '', '#/' + it[0]);
  const seq = ++navSeq;
  leave();
  nav = Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
  document.title = `${it[1]} · SMDR PABX`;
  $$('.side a').forEach(a => { const on = a.dataset.m === it[0]; a.classList.toggle('on', on); on ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current'); });
  const bar = $('#bar') || node(h`<div id="bar"></div>`), page = node(h`<div class="page"></div>`);
  bar.className = ''; main.scrollTop = 0;
  main.replaceChildren(bar, node(h`<div class="pre"><span class="spinner"></span><span>Membuka ${it[1]}…</span></div>`));
  void bar.offsetWidth; bar.className = 'go';
  try {
    const [mod] = await Promise.all([import(`./pages/${it[0]}.js?v=${V}`), lookups(), new Promise(r => setTimeout(r, 180))]);
    if (seq !== navSeq) return;
    main.replaceChildren(bar, page);
    const c = await mod.default(page, App, it[0] === p ? Object.fromEntries(new URLSearchParams(q || '')) : {});
    if (typeof c === 'function') seq === navSeq ? cleanup = c : c();
  } catch (e) {
    if (seq !== navSeq || !me) return; console.error(e);
    main.replaceChildren(bar, node(h`<div class="page"><div class="card empty">${icon('warn')}<b>Halaman gagal dibuka</b>${e.message}<button class="btn s" data-r>Coba lagi</button></div></div>`)); $('[data-r]', main).onclick = route;
  }
  bar.className = 'done';
}
addEventListener('hashchange', route);
const head = (t, sub, acts) => h`<div class="head noprint"><div class="t"><h1>${t}</h1>${sub ? h`<p>${sub}</p>` : ''}</div><div class="acts">${acts || ''}</div></div>`;

function shell() {
  put($('#app'), h`<div class="shell"><div class="brand"><img src="assets/favicon.svg" alt=""><div><b>SMDR PABX</b><span>${me.company}</span></div></div>
  <header class="top"><button class="ib" data-side title="Kecilkan / lebarkan menu" aria-label="Kecilkan atau lebarkan menu">${icon('sidebar')}</button><span class="sp"></span>
  ${can('anomalies') ? h`<button class="ib" data-bell title="Anomali baru" aria-label="Anomali baru">${icon('bell')}<span class="dot" hidden></span></button>` : ''}
  <button class="ib" data-look title="Tampilan" aria-label="Tampilan">${icon('sun')}</button><button class="ib" data-full title="Layar penuh" aria-label="Layar penuh">${icon('expand')}</button>
  <button class="btn ghost" data-user>${icon('user')}<span class="nowrap">${me.user.name}</span>${icon('down', 's')}</button></header>
  <nav class="side" aria-label="Menu utama">${MENU.map(([g, its]) => { const x = its.filter(i => can(i[0])); return x.length ? h`${g ? h`<h6>${g}</h6>` : ''}${x.map(i => h`<a href="#/${i[0]}" data-m="${i[0]}" title="${i[1]}">${icon(i[2])}<span>${i[1]}</span>${i[0] === 'anomalies' ? h`<b class="badge bad cnt" data-ac hidden></b>` : ''}</a>`)}` : ''; })}</nav>
  <main class="main"><div id="bar"></div></main></div><div class="scrim"></div>`);
  $('[data-side]').onclick = () => { if (innerWidth <= 960) document.body.classList.toggle('navopen'); else { const m = root.dataset.sidebar === 'mini'; if (m) delete root.dataset.sidebar; else root.dataset.sidebar = 'mini'; pref.set('sidebar', m ? '' : 'mini'); } };
  $('.scrim').onclick = () => document.body.classList.remove('navopen');
  $('[data-full]').onclick = () => full();
  const bell = $('[data-bell]'); if (bell) bell.onclick = () => go('anomalies', { status: 'baru' });
  $('[data-look]').onclick = e => {
    const t = pref.get('theme') || 'system', a = root.dataset.accent;
    const p = pop(e.currentTarget, h`${[['light', 'Terang', 'sun'], ['dark', 'Gelap', 'moon'], ['system', 'Ikuti perangkat', 'monitor']].map(([k, l, i]) => h`<button class="mi ${k === t ? 'on' : ''}" data-t="${k}">${icon(i, 's')}${l}</button>`)}<hr>${[['jpc', 'Aksen Biru JPC', '#0070b8'], ['amber', 'Aksen Amber Filament', '#f59e0b']].map(([k, l, c]) => h`<button class="mi ${k === a ? 'on' : ''}" data-a="${k}"><i style="width:14px;height:14px;border-radius:50%;background:${c};margin:0 1px"></i>${l}</button>`)}`);
    if (p) p.onclick = ev => { const b = ev.target.closest('button'); if (!b) return; if (b.dataset.t) setTheme(b.dataset.t); else { root.dataset.accent = b.dataset.a; pref.set('accent', b.dataset.a); } closePop(); };
  };
  $('[data-user]').onclick = e => {
    const p = pop(e.currentTarget, h`<div class="pad"><b>${me.user.name}</b><div class="small muted">${me.user.username} · ${me.user.role}</div></div><hr><button class="mi" data-pw>${icon('key', 's')}Ganti password</button><button class="mi" data-out>${icon('logout', 's')}Keluar</button>`); if (!p) return;
    $('[data-pw]', p).onclick = () => { closePop(); changePassword(); };
    $('[data-out]', p).onclick = async () => { closePop(); leave(); await new Promise(r => setTimeout(r, 200)); try { await post('auth.logout'); } catch { /* tetap keluar */ } stopTick(); me = null; showLogin(); };
  };
}

function changePassword(locked) {
  const m = modal({ title: locked ? 'Buat password baru' : 'Ganti password', locked, sub: locked ? 'Akun ini memakai password sementara. Ganti dulu untuk melanjutkan.' : 'Sesi di perangkat lain akan dihentikan.', body: h`<form class="form2" novalidate>${[{ name: 'confirm_password', label: 'Password saat ini', type: 'password', required: 1, wide: 1 }, { name: 'password', label: 'Password baru', type: 'password', required: 1, wide: 1, help: 'Minimal 10 karakter, memuat huruf dan angka.' }, { name: 'repeat', label: 'Ulangi password baru', type: 'password', required: 1, wide: 1 }].map(f => fieldHtml(f, ''))}<button hidden></button></form>`, foot: h`<span style="flex:1"></span>${locked ? '' : h`<button class="btn" data-x>Batal</button>`}<button class="btn primary" data-ok>Simpan password</button>` });
  const f = $('form', m.el);
  const save = async () => {
    const d = collect(f); showErrors(f);
    if (d.password !== d.repeat) return showErrors(f, { repeat: 'Tidak sama dengan password baru' });
    try { await post('auth.password', { confirm_password: d.confirm_password, password: d.password }); m.close(); toast('Password berhasil diganti.'); if (locked) { me.user.must_change_password = false; start(); } } catch (e) { e.fields ? showErrors(f, e.fields) : fail(e); }
  };
  $('[data-ok]', m.el).onclick = save; f.onsubmit = e => { e.preventDefault(); save(); };
}
let forcing = false;
function forcePassword() { if (forcing) return; forcing = true; put($('#app'), h`<div class="splash"></div>`); changePassword(true); }

// ---------- Detak latar: backup harian & jumlah anomali ----------
let tickT;
const stopTick = () => clearInterval(tickT);
async function tick() {
  if (!me) return;
  try {
    const r = await post('system.tick', {}, { headers: { 'X-Background': '1' } });
    if (r.backup) toast('Backup harian otomatis selesai dibuat.', 'info'); if (r.backup_error) toast(r.backup_error, 'bad');
    [$('.top .dot'), $('[data-ac]')].forEach(d => { if (d) { d.hidden = !r.anomalies; d.textContent = r.anomalies > 99 ? '99+' : r.anomalies; } });
  } catch { /* dicoba lagi nanti */ }
}

// ---------- Login & instalasi ----------
async function device() {
  const n = navigator, o = { screen: `${screen.width}×${screen.height} @${devicePixelRatio}x`, timezone: Intl.DateTimeFormat().resolvedOptions().timeZone, language: n.language, platform: n.platform, cores: n.hardwareConcurrency, memory: n.deviceMemory ? n.deviceMemory + ' GB' : undefined, touch: n.maxTouchPoints ? 'ya' : 'tidak' };
  try { const u = await n.userAgentData?.getHighEntropyValues(['model', 'platformVersion', 'architecture']); if (u) { o.model = u.model || undefined; o.arch = u.architecture; const v = parseInt(u.platformVersion); o.platform = u.platform === 'Windows' ? `Windows ${v >= 13 ? 11 : v > 0 ? 10 : ''}` : `${u.platform} ${u.platformVersion}`; } } catch { /* opsional */ }
  try { const g = document.createElement('canvas').getContext('webgl'), x = g?.getExtension('WEBGL_debug_renderer_info'); if (x) o.gpu = g.getParameter(x.UNMASKED_RENDERER_WEBGL); } catch { /* opsional */ }
  return o;
}
const authBox = (t, s, b) => put($('#app'), h`<div class="auth"><div class="card box"><div class="logo"><img src="assets/favicon.svg" alt=""><h1>${t}</h1><p class="muted">${s}</p></div>${b}</div></div>`);
let lockT;
async function showLogin(msg) {
  clearInterval(lockT); cleanup = null; navSeq++; closePop(); $$('.modal').forEach(m => m._close?.()); forcing = false; document.title = 'Masuk · SMDR PABX';
  if (document.fullscreenElement && document.fullscreenElement !== root) document.exitFullscreen();
  let s; try { s = await get('auth.status'); } catch (e) { return fatal(e); }
  if (!s.installed) return showSetup(s); if (s.me) { me = s.me; return start(); }
  authBox('Masuk', s.company, h`<div data-m>${msg ? h`<div class="note">${icon('info')}<div>${msg}</div></div>` : ''}</div><form novalidate>${fieldHtml({ name: 'username', label: 'Username', attrs: 'autocomplete="username" autocapitalize="none" spellcheck="false"' }, '')}<label class="fld"><span>Password</span><input class="in" type="password" name="password" autocomplete="current-password"></label><button class="btn primary">Masuk</button></form>`);
  const f = $('.auth form'), m = $('[data-m]'), b = $('button', f);
  const lock = l => {
    let n = l.locked_for; b.disabled = true; $$('input', f).forEach(i => i.disabled = true);
    put(m, h`<div class="note bad">${icon('lock')}<div><b>Login dikunci sementara</b><br>Terlalu banyak percobaan gagal dari browser ini. Coba lagi dalam<div class="cd"></div></div></div>`);
    const t = () => { if (n <= 0) { clearInterval(lockT); showLogin(); return; } $('.cd', m).textContent = `${n >= 3600 ? Math.floor(n / 3600) + ':' : ''}${String(Math.floor(n % 3600 / 60)).padStart(2, '0')}:${String(n % 60).padStart(2, '0')}`; n--; };
    clearInterval(lockT); lockT = setInterval(t, 1000); t();
  };
  if (s.lock.locked_for) return lock(s.lock);
  const warn = l => l.fails ? h`<div class="note ${l.left <= 2 ? 'bad' : 'warn'}">${icon('warn')}<div>Sudah <b>${l.fails} kali</b> salah. Tersisa <b>${l.left} percobaan</b> sebelum browser ini dikunci.</div></div>` : '';
  if (!msg) put(m, warn(s.lock));
  $('input', f).focus();
  f.onsubmit = async e => {
    e.preventDefault(); if (b.disabled) return;
    const d = collect(f); if (!d.username || !d.password) return put(m, h`<div class="note warn">${icon('warn')}<div>Isi username dan password.</div></div>`);
    b.disabled = true; put(b, h`<span class="spinner s"></span>Memeriksa…`);
    try { me = await post('auth.login', { ...d, device: await device() }); start(); }
    catch (x) { b.disabled = false; put(b, 'Masuk'); if (x.locked_for) return lock(x); put(m, h`<div class="note bad">${icon('warn')}<div><b>${x.message}</b></div></div>${x.fails ? warn(x) : ''}`); f.password.value = ''; f.password.focus(); }
  };
}
function showSetup(s) {
  if (!s.local) return authBox('Belum dipasang', 'SMDR PABX v2', h`<div class="note warn">${icon('info')}<div>Demi keamanan, pemasangan pertama hanya bisa dilakukan dari komputer server lewat alamat <b>http://localhost</b>.</div></div>`);
  authBox('Pasang SMDR PABX', 'Buat akun Super Admin pertama. Database dibuat otomatis dan terpisah dari aplikasi lama.', h`<form novalidate>${[{ name: 'name', label: 'Nama lengkap' }, { name: 'username', label: 'Username', help: 'Huruf kecil, angka, titik, atau minus.' }, { name: 'password', label: 'Password', type: 'password', help: 'Minimal 10 karakter, memuat huruf dan angka.' }, { name: 'repeat', label: 'Ulangi password', type: 'password' }].map(f => fieldHtml(f, ''))}<button class="btn primary">Pasang aplikasi</button></form>`);
  const f = $('.auth form'); $('input', f).focus();
  f.onsubmit = async e => { e.preventDefault(); const d = collect(f); showErrors(f); if (d.password !== d.repeat) return showErrors(f, { repeat: 'Tidak sama dengan password' }); $('button', f).disabled = true; try { await post('setup.run', d); showLogin('Pemasangan selesai. Masuk dengan akun yang baru dibuat.'); } catch (x) { $('button', f).disabled = false; x.fields ? showErrors(f, x.fields) : fail(x); } };
}
const fatal = e => { authBox('Tidak dapat dibuka', 'SMDR PABX', h`<div class="note bad">${icon('warn')}<div>${e.message}</div></div><button class="btn">Coba lagi</button>`); $('.auth .btn').onclick = () => location.reload(); };

async function start() {
  clearInterval(lockT); look = null; forcing = false;
  if (me.user.must_change_password) return forcePassword();
  shell(); route(); stopTick(); setTimeout(tick, 1500); tickT = setInterval(tick, 300000);
}

const App = { $, $$, h, put, node, icon, esc, num, rp, date, time, dt, month, dur, durLong, ago, size, updated, dir, DIR, CAT, badge, coMark, MARK, markOf, numText, whyNo, numCell, callStatus, get, post, upload, download, can, toast, fail, pop, closePop, modal, confirm, autosave, form, fieldHtml, collect, showErrors, lazy, table, chart, chartCard, full, go, head, lookups, pref, tick, reload: route, get me() { return me; }, get look() { return look; }, logoutTo(msg) { stopTick(); leave(); me = null; showLogin(msg); } };
showLogin();
