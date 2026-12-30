/** Tab "Per ekstensi" di halaman Laporan. */
export default async function (host, A, q, end) {
  const { h, $, put, icon, num } = A, { trendDraw } = await import(`./dashboard.js?v=${document.documentElement.dataset.v}`), ex = A.can('reports', 'export');
  const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const f = { ext: q.ext || '', start: q.start || iso(new Date(end.getFullYear(), end.getMonth(), 1)), end: q.end || iso(new Date(end.getFullYear(), end.getMonth() + 1, 0)) };
  const exts = (A.look.ext || []).map(x => [x.ext, x.name ? `${x.ext} · ${x.name}` : x.ext]);
  put(host, h`<div class="card tb noprint" style="margin-bottom:18px;border:0"><select class="in" name="ext" style="width:240px" aria-label="Ekstensi"><option value="">Semua ekstensi (rekap)</option>${exts.map(([k, l]) => h`<option value="${k}" ${k === f.ext ? 'selected' : ''}>${l}</option>`)}</select><label class="nowrap">Dari <input class="in" type="date" name="start" style="width:150px" value="${f.start}"></label><label class="nowrap">Sampai <input class="in" type="date" name="end" style="width:150px" value="${f.end}"></label><span class="sp"></span><span class="acts" data-a></span></div><div data-o></div>`);
  const T = (hd, rows, r = 1) => h`<table><thead><tr>${hd.map((x, i) => h`<th class="${i >= r ? 'r' : ''}">${x}</th>`)}</tr></thead><tbody>${rows.length ? rows.map(x => h`<tr>${x.map((y, i) => h`<td class="${i >= r ? 'r num' : ''}">${y}</td>`)}</tr>`) : h`<tr><td colspan="${hd.length}">Tidak ada data.</td></tr>`}</tbody></table>`;
  const sec = (t, b) => h`<section><h2>${t}</h2>${b}</section>`, o = $('[data-o]', host), a = $('[data-a]', host);
  let seq = 0;
  const pick = x => { f.ext = x; $('[name=ext]', host).value = x; load(); $('.main').scrollTop = 0; };
  async function load() {
    const s = ++seq; history.replaceState(null, '', '#/reports?' + new URLSearchParams({ tab: 'ext', ...f }));
    if (!f.start || !f.end || f.start > f.end) { put(o, h`<div class="card empty">${icon('calendar')}<b>Pilih rentang tanggal yang benar</b></div>`); put(a, ''); return; }
    if (!f.ext) {
      put(a, ''); put(o, h`<section class="card"></section>`);
      A.table($('.card', o), {
        route: 'reports.extlist', params: { start: f.start, end: f.end }, search: 'Cari ekstensi, nama, departemen…', exports: ex && 'reports.extlistexport', empty: ['Tidak ada panggilan', 'Pilih periode lain.'],
        cols: [{ k: 'ext', l: 'Ekstensi', sort: true, f: r => h`<b>${r.ext}</b>${r.name ? h`<small>${r.name}</small>` : ''}` }, { k: 'internal_out', l: 'Internal', r: 1, sort: true, f: r => h`${num(+r.internal_out + +r.internal_in)}<small class="nowrap">${num(r.internal_out)} keluar, ${num(r.internal_in)} masuk</small>` }, { k: 'in', l: 'Masuk', r: 1, sort: true, f: r => h`${num(r.in)}<small class="nowrap">${num(r.missed)} tak terjawab</small>` }, { k: 'out', l: 'Keluar', r: 1, sort: true, f: r => h`${num(r.out)}<small class="nowrap">${A.dur(r.out_sec)}</small>` }, { k: 'cost', l: 'Est. biaya', r: 1, sort: true, f: r => h`<span class="nowrap">${A.rp(r.cost)}</span>` }, { k: 'last_at', l: 'Terakhir', sort: true, f: r => h`<span class="nowrap">${A.date(r.last_at)}</span><small>${A.time(r.last_at)}</small>` }],
        acts: () => h`<button class="btn s" data-act="open">Buka laporan</button>`, on: { open: r => pick(r.ext) },
      });
      return;
    }
    put(a, h`<button class="btn s" data-back>${icon('left', 's')}Semua ekstensi</button>${ex ? h`<button class="btn s" data-x>${icon('download', 's')}Excel</button><button class="btn primary s" data-p disabled>${icon('print', 's')}Cetak / simpan PDF</button>` : ''}`);
    $('[data-back]', a).onclick = () => pick('');
    if (ex) { $('[data-x]', a).onclick = () => A.download('reports.extexport', { ...f, fmt: 'xlsx' }).catch(A.fail); $('[data-p]', a).onclick = () => { const t = document.title; document.title = `Laporan ekstensi ${f.ext} ${f.start} sd ${f.end}`; window.print(); document.title = t; }; }
    put(o, h`<div class="paper"><span class="sk" style="height:40px;margin-bottom:16px"></span><span class="sk" style="height:90px;margin-bottom:16px"></span><span class="sk" style="height:220px"></span></div>`);
    let d; try { d = await A.get('reports.ext', { ...f, log: 1 }); } catch (e) { if (s === seq) put(o, h`<div class="card empty">${icon('warn')}<b>Laporan tidak dapat dibuat</b>${e.message}</div>`); return; }
    if (s !== seq || !host.isConnected) return; const c = d.cards, w = d.employees;
    put(o, h`<article class="paper"><div class="rh"><div><h1>Laporan Ekstensi ${d.ext}</h1><b>${w.length ? w.map(x => x.name).join(', ') : 'Nama belum didaftarkan'}</b>${w[0] ? h`<div>${[...new Set(w.flatMap(x => [x.position, x.department, x.location]).filter(Boolean))].join(' · ')}</div>` : ''}</div><div style="text-align:right"><div>${A.me.company}</div><div>Periode <b>${A.date(d.start)} – ${A.date(d.end)}</b></div><div>Dibuat ${A.dt(d.printed_at)}</div></div></div>
    <div class="k">${[['Telepon keluar', num(c.out), `bicara ${A.durLong(c.out_sec)}`], ['Telepon masuk dijawab', num(c.in), `${num(c.missed)} tak terjawab, ${num(c.transfer)} dari transfer`], ['Internal', num(+c.internal_out + +c.internal_in), `${num(c.internal_out)} menelepon, ${num(c.internal_in)} menerima`], ['Estimasi biaya', A.rp(c.cost), +c.longest ? `panggilan terlama ${A.dur(c.longest)}` : 'panggilan keluar']].map(([l, v, x]) => h`<div><span>${l}</span><b>${v}</b><span>${x}</span></div>`)}</div>
    <section><h2>Aktivitas ${d.trend.unit === 'day' ? 'harian' : 'bulanan'}</h2><div class="legend">${Object.values(A.DIR).map(([l, k]) => h`<span><i style="background:var(${k})"></i>${l}</span>`)}</div><div class="plot"></div></section>
    <div class="two">${sec('Nomor tujuan (menurut biaya)', T(['Nomor', 'Kali', 'Durasi', 'Biaya'], d.dest.map(r => [r.label || 'Tidak tercatat', num(r.total), A.dur(r.sec), A.rp(r.cost)])))}${sec('Kategori panggilan keluar', T(['Kategori', 'Kali', 'Durasi', 'Biaya'], d.category.map(r => [A.CAT[r.category], num(r.total), A.dur(r.sec), A.rp(r.cost)])))}
    ${sec('Penelepon dari luar', T(['Nomor', 'Kali', 'Tak terjawab', 'Durasi'], d.callers.map(r => [(r.mark ? `${r.label} · ${r.mark}` : r.label) || 'Tidak tercatat', num(r.total), num(r.missed), A.dur(r.sec)])))}${sec('Rekan ekstensi internal', T(['Ekstensi', 'Menelepon', 'Menerima', 'Total'], d.peers.map(r => [r.name ? `${r.peer} · ${r.name}` : r.peer, num(r.made), num(r.received), num(r.total)])))}</div>
    <section class="long"><h2>Riwayat panggilan (${num(d.rows.length)}${d.rows.length >= 5000 ? ', dibatasi 5.000 baris pertama' : ''})</h2>${T(['Waktu', 'Arah', 'Lawan bicara', 'CO', 'Dasar tarif / status', 'Durasi', 'Biaya'], d.rows.map(r => { const got = r.direction === 'internal' && r.ext !== d.ext; return [A.dt(r.call_at), r.direction === 'internal' ? (got ? 'Internal masuk' : 'Internal keluar') : A.DIR[r.direction][0], r.direction === 'internal' ? 'EXT ' + (got ? r.ext + (r.ext_name ? ' · ' + r.ext_name : '') : r.number + (r.number_name ? ' · ' + r.number_name : '')) : A.numText(r) + (r.mark_label ? ` · ${r.mark_label}` : ''), r.co || '', r.direction === 'out' ? r.tariff : +r.missed ? 'Tak terjawab' : r.cd === 'TR' ? 'Transfer' : '', r.duration_sec == null ? '' : A.dur(r.duration_sec), r.direction === 'out' ? A.rp(r.cost) : '']; }), 5)}</section>
    <p style="margin-top:10px;color:var(--ink3)">Biaya adalah estimasi menurut tarif IndiHome${d.ppn ? ` termasuk PPN ${d.ppn}%` : ', belum termasuk PPN'}, bukan tagihan resmi. PABX tidak mencatat durasi panggilan internal.</p></article>`);
    const t = trendDraw(A)(d.trend); if (t) await A.chart($('.plot', o), { ...t.cfg, print: 1 }); else put($('.plot', o), 'Tidak ada panggilan pada periode ini.');
    const p = $('[data-p]', a); if (p && s === seq) p.disabled = false;
  }
  $('.tb', host).onchange = e => { if (e.target.name in f) { f[e.target.name] = e.target.value; load(); } };
  load();
}
