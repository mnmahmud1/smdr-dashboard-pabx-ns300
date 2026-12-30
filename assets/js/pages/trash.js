export default async function (el, A, q) {
  const { h, $, put, icon, badge, num } = A, M = 'trash', u = A.can(M, 'update'), d = A.can(M, 'delete'), info = await A.get('trash.info'), T = info.types;
  put(el, h`${A.head('Recycle Bin', 'Semua data yang dihapus masuk ke sini dan bisa dipulihkan.', d ? h`<button class="btn danger" data-empty>${icon('trash', 's')}Kosongkan</button>` : '')}
  <div class="note">${icon('info')}<div>${info.keep ? `Data dihapus permanen secara otomatis setelah ${num(info.keep)} hari.` : 'Data disimpan sampai Anda menghapusnya secara permanen.'}${A.can('settings', 'update') ? h` <a href="#/settings">Ubah di Pengaturan</a>` : ''}</div></div><section class="card" data-t></section>`);
  const left = r => { const n = info.keep - Math.floor((Date.now() - new Date(r.deleted_at.replace(' ', 'T'))) / 864e5); return n > 1 ? `${num(n)} hari lagi` : 'Segera dihapus'; };
  const after = () => { t.load(); A.lookups(true); };
  const result = r => {
    const ok = r.restored ? `${num(r.restored)} data dipulihkan${r.rows > r.restored ? ` (${num(r.rows)} panggilan)` : ''}.` : '', dup = r.dup ? `${num(r.dup)} panggilan sudah ada di riwayat, jadi tidak digandakan.` : '';
    if (r.failed.length) A.modal({ title: r.restored ? 'Sebagian belum dipulihkan' : 'Belum bisa dipulihkan', body: h`${ok || dup ? h`<p style="margin-bottom:12px">${ok} ${dup}</p>` : ''}<div class="tw"><table class="t"><thead><tr><th>Data</th><th>Penyebab</th></tr></thead><tbody>${r.failed.map(x => h`<tr><td><b>${x.title}</b><small>${x.type}</small></td><td>${x.reason}</td></tr>`)}</tbody></table></div>` });
    else A.toast(`${ok} ${dup}`.trim());
  };
  const restore = async ids => { try { const r = await A.post('trash.restore', { ids }); result(r); after(); return true; } catch (e) { A.fail(e); return false; } };
  const purge = async (ids, name) => { const r = await A.confirm({ title: name ? `Hapus permanen ${name}?` : `Hapus permanen ${num(ids.length)} data?`, text: 'Data ini tidak bisa dipulihkan lagi dari Recycle Bin.', danger: 1, ok: 'Hapus permanen', run: () => A.post('trash.purge', { ids }) }); if (r) { A.toast(`${num(r.deleted)} data dihapus permanen.`); after(); } return r; };
  const view = async r => {
    let x; try { x = await A.get('trash.view', { id: r.id }); } catch (e) { A.fail(e); return; }
    const f = x.rows ? h`<p class="small muted" style="margin:14px 0 8px">${x.item.n > x.rows.length ? `Menampilkan ${num(x.rows.length)} dari ${num(x.item.n)} panggilan.` : `${num(x.item.n)} panggilan.`}</p><div class="tw" style="max-height:50vh;overflow:auto"><table class="t"><thead><tr><th>Waktu</th><th>Arah</th><th>Ekstensi</th><th>CO</th><th>Nomor</th><th class="r">Durasi</th></tr></thead><tbody>${x.rows.map(c => h`<tr><td class="nowrap">${A.dt(c.call_at)}</td><td>${A.DIR[c.direction][0]}</td><td>${c.ext}</td><td>${c.co || ''}</td><td class="num">${c.number || '–'}${c.label ? h`<small>${c.label}</small>` : ''}</td><td class="r num">${+c.missed ? 'Tak terjawab' : c.duration_sec == null ? '' : A.dur(c.duration_sec)}</td></tr>`)}</tbody></table></div>`
      : h`<dl class="dl" style="margin-top:14px">${x.fields.map(([l, v]) => h`<dt>${l}</dt><dd style="overflow-wrap:anywhere">${v}</dd>`)}</dl>`;
    A.modal({ title: r.title, wide: !!x.rows, body: h`<div class="small muted">${T[r.type].label}, dihapus ${A.dt(r.deleted_at)} oleh ${r.deleted_by}</div>${r.type === 'backup' ? h`<p style="margin-top:12px">${r.detail}</p>` : f}` });
  };
  const t = A.table($('[data-t]', el), {
    route: M + '.list', search: 'Cari nama, nomor, pengguna…', initial: q.type ? { type: q.type } : {}, empty: ['Recycle Bin kosong', 'Data yang dihapus akan muncul di sini.'],
    filters: [{ k: 'type', l: 'Jenis data', options: Object.entries(T).map(([k, v]) => [k, v.label]) }, { k: 'by', l: 'Dihapus oleh', options: info.by.map(x => [x, x]) }, { k: 'start', l: 'Dihapus dari', type: 'date' }, { k: 'end', l: 'Sampai', type: 'date' }],
    bulk: [...(u ? [{ label: 'Pulihkan', icon: 'undo', cls: 'primary', run: restore }] : []), ...(d ? [{ label: 'Hapus permanen', run: ids => purge(ids) }] : [])],
    cols: [{ k: 'title', l: 'Data', sort: true, f: r => h`<b style="overflow-wrap:anywhere">${r.title}</b>${r.detail ? h`<small>${r.detail}</small>` : ''}` }, { k: 'type', l: 'Jenis', sort: true, f: r => badge(T[r.type].label) }, { k: 'n', l: 'Isi', r: 1, sort: true, f: r => r.type === 'import' ? `${num(r.n)} panggilan` : '1 data' }, { k: 'deleted_at', l: 'Dihapus', sort: true, f: r => h`<span class="nowrap">${A.dt(r.deleted_at)}</span><small>oleh ${r.deleted_by}</small>` }, ...(info.keep ? [{ k: 'left', l: 'Hapus otomatis', f: r => h`<span class="nowrap">${left(r)}</span>` }] : [])],
    acts: r => h`<button class="ib s" data-act="view" title="Lihat isi" aria-label="Lihat isi">${icon('eye', 's')}</button>${u && T[r.type].can ? h`<button class="btn s" data-act="res">${icon('undo', 's')}Pulihkan</button>` : ''}${d && T[r.type].can ? h` <button class="ib s" data-act="del" title="Hapus permanen" aria-label="Hapus permanen">${icon('trash', 's')}</button>` : ''}`,
    on: { view, res: async (r, b) => { b.disabled = true; await restore([r.id]); b.disabled = false; }, del: r => purge([r.id], r.title) },
  });
  if (d) $('[data-empty]', el).onclick = async () => { const r = await A.confirm({ title: 'Kosongkan Recycle Bin?', text: 'Semua data di dalamnya dihapus permanen dan tidak bisa dipulihkan lagi dari sini.', danger: 1, ok: 'Kosongkan', typed: 'KOSONGKAN', run: () => A.post('trash.empty') }); if (r) { A.toast(`${num(r.deleted)} data dihapus permanen.`); after(); } };
}
