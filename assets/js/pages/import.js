const EX = `08/09/26 01:29PM   101    EXT223
08/09/26 01:29PM   101 01 <I>622155501234           0'04 00:00'38
29/12/26 04:17PM   302 01 <I>BLOKIR 1 6281200000001 0'14 00:00'10
10/09/26 09:33AM   109 03 5550123                        00:01'12`;

export default async function (el, A) {
  const { h, $, $$, put, icon, num, badge } = A;
  const info = await A.get('import.open'), create = A.can('import', 'create');
  put(el, h`${A.head('Impor SMDR', 'Tempel hasil tarikan PABX apa adanya, periksa preview, lalu simpan. Tidak perlu Colab, Excel, atau CSV lagi.')}
  ${create ? h`<div class="tabs"><button data-tab="paste" class="on">${icon('clipboard', 's')}Tempel teks</button><button data-tab="file">${icon('file', 's')}Berkas .TXT</button>${info.legacy !== null ? h`<button data-tab="legacy">${icon('undo', 's')}Dari aplikasi lama</button>` : ''}</div>
  <section class="card" data-filebox hidden style="margin-bottom:18px"><div class="body"><label class="drop" tabindex="0"><input type="file" accept=".txt,.log,text/plain" multiple hidden>${icon('file', 'l')}<b>Pilih atau seret berkas Capture SMDR (.TXT)</b><span class="small muted">Bisa beberapa berkas sekaligus. Data yang sama tidak akan masuk dua kali.</span></label></div></section>
  <section class="card" data-in style="margin-bottom:18px"><header><h3>Data mentah PABX<small data-name>Salin semua teks dari HyperTerminal. Header dan baris password boleh ikut.</small></h3><span class="saved" data-s></span><button class="btn s" data-clear>Kosongkan</button></header><div class="body"><textarea class="in paste" spellcheck="false" placeholder="${EX}" aria-label="Data mentah PABX"></textarea></div></section>
  <section class="card" data-leg hidden style="margin-bottom:18px"><div class="body"></div></section>
  <section class="card" data-prev style="margin-bottom:18px"></section>` : ''}
  <section class="card"><header><h3>Riwayat impor</h3></header><div data-ht></div></section>`);

  const S = { paste: 'Tempel teks', file: 'Berkas', legacy: 'Aplikasi lama' };
  const hist = A.table($('[data-ht]', el), {
    route: 'import.batches', params: { quiet: 1 }, search: 'Cari berkas atau pengguna…', empty: ['Belum ada impor', 'Riwayat setiap penyimpanan akan muncul di sini.'],
    filters: [{ k: 'source', l: 'Sumber', options: Object.entries(S) }, { k: 'status', l: 'Status', options: [['aktif', 'Aktif'], ['batal', 'Dibatalkan']] }, { k: 'start', l: 'Diimpor dari', type: 'date' }, { k: 'end', l: 'Sampai', type: 'date' }],
    cols: [
      { k: 'id', l: 'No.', sort: true, f: r => '#' + r.id },
      { k: 'source', l: 'Sumber', f: r => h`${S[r.source]}${r.filename ? h`<small style="max-width:260px;overflow-wrap:anywhere">${r.filename}</small>` : ''}` },
      { k: 'date_from', l: 'Periode data', sort: true, f: r => h`<span class="nowrap">${A.date(r.date_from)} –</span> <span class="nowrap">${A.date(r.date_to)}</span>` },
      { k: 'imported', l: 'Tersimpan', r: 1, sort: true, f: r => num(r.imported) }, { k: 'duplicates', l: 'Duplikat', r: 1, f: r => num(r.duplicates) }, { k: 'skipped', l: 'Dilewati', r: 1, f: r => num(r.skipped) },
      { k: 'status', l: 'Status', f: r => r.status === 'aktif' ? badge('Aktif', 'good') : badge('Dibatalkan') }, { k: 'created_at', l: 'Terakhir diubah', sort: true, f: A.updated },
    ],
    acts: r => h`${+r.has_raw ? h`<button class="ib s" data-act="raw" title="Lihat teks asli" aria-label="Lihat teks asli">${icon('eye', 's')}</button>` : ''}${r.status === 'aktif' && A.can('calls') ? h`<a class="ib s" href="#/calls?batch=${r.id}" title="Lihat panggilan" aria-label="Lihat panggilan">${icon('phone', 's')}</a>` : ''}${r.status === 'aktif' && A.can('import', 'delete') ? h`<button class="ib s" data-act="undo" title="Batalkan impor ini" aria-label="Batalkan impor ini">${icon('undo', 's')}</button>` : ''}`,
    on: {
      raw: async r => { try { const b = await A.get('import.raw', { id: r.id }); A.modal({ title: `Teks asli impor #${r.id}`, wide: 1, body: h`<pre class="raw">${b.raw_text}</pre>` }); } catch (e) { A.fail(e); } },
      undo: async r => { const x = await A.confirm({ title: `Batalkan impor #${r.id}?`, danger: 1, ok: 'Batalkan impor', text: `${num(r.remaining)} panggilan dari impor ini akan dikeluarkan dari riwayat dan statistik, lalu masuk ke Recycle Bin.`, run: () => A.post('import.undo', { id: r.id }) }); if (x) { A.toast(`${num(x.deleted)} panggilan dipindahkan ke Recycle Bin.`); hist.load(); if (create) preview(); } },
    },
  });
  if (!create) return;

  const ta = $('textarea', el), P = $('[data-prev]', el), nm = $('[data-name]', el), nm0 = nm.textContent;
  let rows = [], src = { source: 'paste', filename: '' }, tbl = null, seq = 0, t, sum = 0, view = '';
  const inc = new Set(), exc = new Set();
  const as = A.autosave('import', $('[data-s]', el), () => ({ text: ta.value, ...src }));
  const on = r => !!r.direction && (r.kind === 'ok' ? !exc.has(r.line) : inc.has(r.line));
  const kind = r => r.status === 'ignored' ? 'ignored' : r.status === 'error' ? 'error' : r.dup ? 'dup' : r.status === 'check' ? 'check' : 'ok';
  const K = { ok: ['Siap disimpan', 'good', 'ok'], check: ['Perlu dicek', 'warn', 'warn'], error: ['Tidak terbaca', 'bad', 'x'], dup: ['Sudah ada', '', 'clipboard'], ignored: ['Bukan panggilan', '', 'info'] };

  const blank = () => { tbl = null; put(P, h`<div class="empty">${icon('table')}<b>Preview akan muncul di sini</b>Tempel teks di atas; hasilnya langsung terlihat sebelum ada yang disimpan.</div>`); };
  async function preview() {
    const s = ++seq;
    if (!ta.value.trim()) { rows = []; blank(); return; }
    if (!tbl) put(P, h`<div class="body"><span class="sk" style="height:56px;margin-bottom:14px"></span><span class="sk" style="height:220px"></span></div>`); else P.classList.add('loading');
    try { const d = await A.post('import.preview', { text: ta.value }); if (s !== seq || !el.isConnected) return; rows = d.rows.map(r => ({ ...r, kind: kind(r) })); draw(); }
    catch (e) { if (s !== seq) return; tbl = null; put(P, h`<div class="empty">${icon('warn')}<b>Preview gagal dibuat</b>${e.message}</div>`); }
    P.classList.remove('loading');
  }
  function draw() {
    if (tbl) { tbl.rows(rows); summary(); return; }
    put(P, h`<header><h3>Preview hasil<small data-ps></small></h3><button class="ib s" data-fs title="Layar penuh" aria-label="Layar penuh">${icon('expand', 's')}</button></header><div class="sum" data-sum></div><div data-alert></div><div data-t></div><div class="commit"><div><b data-n></b><div class="small muted" data-n2></div></div><span class="sp"></span><button class="btn primary" data-save></button></div>`);
    $('[data-fs]', P).onclick = () => A.full(P); $('[data-save]', P).onclick = save;
    $('[data-sum]', P).onclick = e => { const b = e.target.closest('[data-k]'); if (!b) return; view = view === b.dataset.k ? '' : b.dataset.k; tbl.filter('kind', view); summary(); };
    view = '';
    tbl = A.table($('[data-t]', P), {
      rows, search: 'Cari di hasil…', text: r => `${r.raw} ${r.call_at || ''} ${A.DIR[r.direction]?.[0] || ''} ${r.reason || ''}`, reload: preview, onfilter: f => { view = f.kind || ''; summary(); },
      rowClass: r => `st-${r.kind} ${r.direction && !on(r) ? 'off' : ''}`,
      filters: [{ k: 'kind', l: 'Status', options: Object.entries(K).map(([k, v]) => [k, v[0]]) }, { k: 'direction', l: 'Arah', options: Object.entries(A.DIR).map(([k, v]) => [k, v[0]]) }, { k: 'nonum', l: 'Nomor', options: [['1', 'Tidak tercatat'], ['0', 'Tercatat']], test: (r, v) => !!r.direction && r.direction !== 'internal' && !r.number === (v === '1') }, { k: 'day', l: 'Tanggal', options: () => [...new Set(rows.filter(r => r.call_at).map(r => r.call_at.slice(0, 10)))].sort().map(d => [d, A.date(d)]), test: (r, v) => r.call_at?.startsWith(v) }],
      cols: [
        { k: 'use', l: '', cls: 'keep', f: r => r.direction ? h`<input type="checkbox" class="ck" data-act="use" ${on(r) ? 'checked' : ''} aria-label="Simpan baris ${r.line}">` : '' },
        { k: 'line', l: 'Baris', sort: true, f: r => h`<span class="muted num">${r.line}</span>` },
        { k: 'kind', l: 'Status', sort: true, cls: 'keep', f: r => h`${badge(...K[r.kind])}${r.reason ? h`<small>${r.reason}</small>` : ''}` },
        { k: 'call_at', l: 'Waktu', sort: true, f: r => r.call_at ? h`<span class="nowrap">${A.date(r.call_at)}</span><small>${A.time(r.call_at)}</small>` : '–' },
        { k: 'direction', l: 'Arah', sort: true, f: r => r.direction ? A.dir(r.direction) : '–' }, { k: 'ext', l: 'Ekstensi', sort: true }, { k: 'co', l: 'CO', sort: true },
        { k: 'number', l: 'Nomor', sort: true, f: r => !r.direction ? '–' : r.direction === 'internal' ? h`<span class="nowrap">EXT ${r.number}</span>` : A.numCell(r) },
        { k: 'ring_sec', l: 'Dering', r: 1, sort: true, f: r => r.ring_sec == null ? '–' : r.ring_sec + ' dtk' }, { k: 'duration_sec', l: 'Durasi', r: 1, sort: true, f: r => A.dur(r.duration_sec) }, { k: 'cd', l: 'Ket.', f: r => r.direction ? A.callStatus(r) : '' },
        { k: 'raw', l: 'Teks asli', cls: 'keep', f: r => h`<span class="rawline mono" title="${r.raw}">${r.raw}</span>` },
      ],
      acts: r => h`<button class="ib s" data-act="edit" title="Perbaiki baris ini" aria-label="Perbaiki baris ${r.line}">${icon('edit', 's')}</button>`,
      on: { use: (r, b) => { const d = r.kind === 'ok'; if (b.checked) d ? exc.delete(r.line) : inc.add(r.line); else d ? exc.add(r.line) : inc.delete(r.line); b.closest('tr').classList.toggle('off', !on(r)); summary(); }, edit },
    });
    summary();
  }
  function summary() {
    const c = { ok: 0, check: 0, error: 0, dup: 0, ignored: 0 }; rows.forEach(r => c[r.kind]++);
    const n = rows.filter(on), ds = rows.filter(r => r.call_at).map(r => r.call_at).sort(); sum = n.length;
    $('[data-ps]', P).textContent = `${num(rows.length)} baris dibaca` + (ds.length ? `, data ${A.date(ds[0])} – ${A.date(ds.at(-1))}` : '');
    put($('[data-sum]', P), Object.entries(K).map(([k, [l, , i]]) => h`<button data-k="${k}" class="${view === k ? 'on' : ''}" aria-pressed="${view === k}"><b>${num(c[k])}</b><span>${icon(i, 's')}${l}</span></button>`));
    put($('[data-alert]', P), c.error + c.check ? h`<div class="note warn" style="margin:14px 16px 4px">${icon('warn')}<div>${c.error ? h`<b>${num(c.error)} baris tidak terbaca</b> karena rusak atau terpotong di terminal, dan tidak akan disimpan. Klik ikon pensil untuk memperbaikinya. ` : ''}${c.check ? h`<b>${num(c.check)} baris perlu dicek</b>; centang bila memang benar.` : ''}</div></div>` : '');
    const no = rows.filter(r => r.direction === 'in' && !r.number && !r.label), al = rows.filter(r => r.alarm), g = {}; no.forEach(r => g[r.co] = (g[r.co] || 0) + 1); const aw = {}; al.forEach(r => aw[r.alarm] = (aw[r.alarm] || 0) + 1);
    if (no.length) $('[data-alert]', P).insertAdjacentHTML('beforeend', String(h`<div class="note" style="margin:14px 16px 4px">${icon('info')}<div><b>${num(no.length)} panggilan masuk tanpa nomor penelepon</b> (${Object.entries(g).sort().map(([k, n]) => `CO ${k}: ${n}`).join(', ')}). Kolomnya memang kosong di data PABX, jadi panggilannya tetap disimpan dengan keterangan.</div></div>`));
    if (al.length) $('[data-alert]', P).insertAdjacentHTML('beforeend', String(h`<div class="note warn" style="margin:14px 16px 4px">${icon('warn')}<div><b>PABX melaporkan alarm penting:</b> ${Object.entries(aw).map(([k, n]) => `${k} (${n}×)`).join(', ')}. Terakhir ${A.dt(al.map(r => r.alarm_at).sort().at(-1))}.</div></div>`));
    const by = k => num(n.filter(r => r.direction === k).length);
    $('[data-n]', P).textContent = sum ? `${num(sum)} panggilan akan disimpan` : 'Tidak ada data baru untuk disimpan';
    $('[data-n2]', P).textContent = sum ? `${by('internal')} internal, ${by('in')} masuk${n.some(r => r.label) ? ` (${num(n.filter(r => r.label).length)} bertanda)` : ''}, ${by('out')} keluar` : c.dup ? 'Semua panggilan ini sudah ada di database.' : '';
    const b = $('[data-save]', P); b.disabled = !sum; put(b, h`${icon('check', 's')}Simpan ${sum ? num(sum) + ' panggilan' : ''}`);
  }
  function edit(r) {
    const m = A.modal({ title: `Perbaiki baris ${r.line}`, wide: 1, sub: 'Sesuaikan dengan format PABX; hasilnya langsung dibaca ulang.', body: h`<label class="fld"><span>Teks baris</span><input class="in mono" name="raw" value="${r.raw}" spellcheck="false"></label><div class="small muted" style="margin-bottom:6px">Contoh yang benar (internal, masuk, masuk bertanda, keluar):</div><pre class="raw">${EX}</pre>`, foot: h`<span style="flex:1"></span><button class="btn" data-x>Batal</button><button class="btn primary" data-ok>Terapkan</button>` });
    const apply = () => { const l = ta.value.replace(/\r\n?/g, '\n').split('\n'); l[r.line - 1] = $('[name=raw]', m.el).value; ta.value = l.join('\n'); as.touch(); m.close(); preview(); };
    $('[data-ok]', m.el).onclick = apply; $('[name=raw]', m.el).onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); apply(); } };
  }
  async function save() {
    const r = await A.confirm({
      title: `Simpan ${num(sum)} panggilan?`, text: 'Data akan masuk ke riwayat, statistik, dan laporan. Impor ini tetap bisa dibatalkan dari Riwayat impor.', ok: 'Simpan',
      run: async () => { try { return await A.post('import.commit', { text: ta.value, include: [...inc], exclude: [...exc], expected: sum, ...src }); } catch (e) { if (e.code === 'stale') preview(); throw e; } },
    });
    if (!r) return;
    if (document.fullscreenElement === P) await document.exitFullscreen();
    await as.discard(); reset(); hist.load(); A.lookups(true);
    A.toast(`${num(r.imported)} panggilan tersimpan sebagai impor #${r.batch_id}.`, 'good', 'Impor selesai');
  }
  const fresh = () => { inc.clear(); exc.clear(); };
  const reset = () => { ta.value = ''; fresh(); src = { source: 'paste', filename: '' }; nm.textContent = nm0; rows = []; seq++; blank(); };
  ta.addEventListener('input', () => { fresh(); as.touch(); clearTimeout(t); t = setTimeout(preview, 450); });
  $('[data-clear]', el).onclick = async () => { if (ta.value && await A.confirm({ title: 'Kosongkan isian?', text: 'Teks dan drafnya akan dihapus. Data yang sudah tersimpan tidak terpengaruh.', ok: 'Kosongkan' })) { reset(); as.discard(); } };

  const tab = k => { $$('.tabs button', el).forEach(b => b.classList.toggle('on', b.dataset.tab === k)); $('[data-filebox]', el).hidden = k !== 'file'; $('[data-in]', el).hidden = k !== 'paste'; P.hidden = k !== 'paste'; $('[data-leg]', el).hidden = k !== 'legacy'; if (k === 'legacy') legacy(); };
  $('.tabs', el).onclick = e => { const b = e.target.closest('[data-tab]'); if (b) tab(b.dataset.tab); };
  const fi = $('input[type=file]', el), dz = $('.drop', el);
  const read = async fs => {
    fs = [...fs]; if (!fs.length) return; if (fs.reduce((a, f) => a + f.size, 0) > 7.5e6) return A.toast('Total ukuran berkas maksimal 7,5 MB.', 'bad');
    const dec = b => { try { return new TextDecoder('utf-8', { fatal: true }).decode(b); } catch { return new TextDecoder('windows-1252').decode(b); } };
    const x = await Promise.all(fs.sort((a, b) => a.name.localeCompare(b.name, 'id', { numeric: true })).map(async f => dec(await f.arrayBuffer())));
    ta.value = x.join('\n'); fresh(); src = { source: 'file', filename: fs.map(f => f.name).join(', ').slice(0, 250) }; nm.textContent = 'Berkas: ' + src.filename; as.touch(); tab('paste'); preview(); fi.value = '';
  };
  fi.onchange = () => read(fi.files); dz.onkeydown = e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fi.click(); } };
  dz.ondragover = e => { e.preventDefault(); dz.classList.add('over'); }; dz.ondragleave = () => dz.classList.remove('over'); dz.ondrop = e => { e.preventDefault(); dz.classList.remove('over'); read(e.dataTransfer.files); };

  async function legacy() {
    const b = $('[data-leg] .body', el); put(b, h`<span class="sk" style="height:140px"></span>`);
    try {
      const d = await A.post('import.legacy');
      put(b, h`<div class="note">${icon('info')}<div>Membaca database lama <b>${info.legacy_db}</b> tanpa mengubahnya. Bila berkas Capture SMDR (.TXT) aslinya masih ada, <b>lebih baik impor berkas itu</b>: sebagian panggilan keluar dan status tak terjawab tidak pernah tersimpan di database lama.</div></div>
      <div class="sum" style="padding:0 0 14px;border:0">${[['Baris lama', d.total], ['Akan disalin', d.new], ['Sudah ada', d.duplicates], ['Bukan panggilan', d.invalid], ['Internal', d.internal], ['Masuk', d.in], ['Keluar', d.out]].map(([l, n]) => h`<button disabled style="cursor:default"><b>${num(n)}</b><span>${l}</span></button>`)}</div>
      ${d.sample.length ? h`<div class="tw" style="margin-bottom:16px"><table class="t"><thead><tr><th>Waktu</th><th>Arah</th><th>Ekstensi</th><th>CO</th><th>Nomor</th><th class="r">Durasi</th></tr></thead><tbody>${d.sample.map(r => h`<tr><td>${A.dt(r.call_at)}</td><td>${A.dir(r.direction)}</td><td>${r.ext}</td><td>${r.co || '–'}</td><td>${r.number || '–'}</td><td class="r num">${A.dur(r.duration_sec)}</td></tr>`)}</tbody></table></div>` : ''}<button class="btn primary" ${d.new ? '' : 'disabled'} data-go>Salin ${num(d.new)} panggilan</button>`);
      $('[data-go]', b).onclick = async () => { const r = await A.confirm({ title: `Salin ${num(d.new)} panggilan?`, text: 'Database lama tidak diubah. Impor ini bisa dibatalkan.', ok: 'Salin', run: () => A.post('import.legacy', { commit: 1 }) }); if (r) { A.toast(`${num(r.imported)} panggilan disalin.`); hist.load(); A.lookups(true); legacy(); } };
    } catch (e) { put(b, h`<div class="empty">${icon('warn')}<b>Database lama tidak terbaca</b>${e.message}</div>`); }
  }
  blank();
  const dr = await as.load();
  if (dr?.data?.text && !ta.value) { ta.value = dr.data.text; if (dr.data.source === 'file') { src = { source: 'file', filename: dr.data.filename || '' }; nm.textContent = 'Berkas: ' + src.filename; } as.show(h`${icon('clock', 's')}Draf ${A.dt(dr.updated_at)} dipulihkan`); preview(); }
  return () => { clearTimeout(t); as.stop(); };
}
