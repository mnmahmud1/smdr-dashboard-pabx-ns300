export const callCols = A => [
  { k: 'call_at', l: 'Waktu', sort: true, f: r => A.h`<span class="nowrap">${A.date(r.call_at)}</span><small>${A.time(r.call_at)}</small>` },
  { k: 'direction', l: 'Arah', sort: true, f: r => A.dir(r.direction) },
  { k: 'ext', l: 'Ekstensi', sort: true, f: r => A.h`<b>${r.ext}</b>${r.ext_name ? A.h`<small>${r.ext_name}</small>` : ''}` },
  { k: 'co', l: 'CO', sort: true, f: r => A.h`<span class="nowrap">${A.coMark(r.co)}</span>` },
  { k: 'number', l: 'Nomor', sort: true, f: r => r.direction === 'internal' ? A.h`<span class="nowrap">EXT ${r.number}</span>${r.number_name ? A.h`<small>${r.number_name}</small>` : ''}` : A.numCell(r) },
  { k: 'ring_sec', l: 'Dering', r: 1, sort: true, f: r => r.ring_sec == null ? '–' : r.ring_sec + ' dtk' },
  { k: 'duration_sec', l: 'Durasi', r: 1, sort: true, f: r => A.dur(r.duration_sec) },
  { k: 'cd', l: 'Status', f: A.callStatus },
];
export const trendDraw = A => d => {
  if (!d.rows.some(r => +r.internal + +r.in + +r.out)) return null;
  const mo = d.unit === 'month', lab = r => mo ? new Date(r.k + '-01T00:00').toLocaleDateString('id-ID', { month: 'short', year: '2-digit' }) : new Date(r.k + 'T00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
  return {
    cfg: { type: 'bar', labels: d.rows.map(lab), title: i => mo ? A.month(d.rows[i].k) : A.date(d.rows[i].k), series: Object.entries(A.DIR).map(([k, [l, c]]) => ({ label: l, color: c, data: d.rows.map(r => r[k]) })) },
    table: { head: [mo ? 'Bulan' : 'Tanggal', 'Internal', 'Masuk', 'Keluar', 'Total'], rows: d.rows.map(r => [mo ? A.month(r.k) : A.date(r.k), A.num(r.internal), A.num(r.in), A.num(r.out), A.num(+r.internal + +r.in + +r.out)]) },
  };
};
export default async function (el, A) {
  const { h, $, put, icon, num } = A, d = p => A.get('dashboard.data', { part: p });
  put(el, h`${A.head('Dashboard', `${A.me.company}${A.me.site ? ' · ' + A.me.site : ''}`, A.can('import', 'create') ? h`<a class="btn primary" href="#/import">${icon('import', 's')}Impor data SMDR</a>` : '')}<div class="grid g4" data-c>${[1, 2, 3, 4].map(() => h`<div class="card stat"><span class="sk" style="width:50%"></span><span class="sk" style="width:35%;height:30px;margin:10px 0"></span><span class="sk" style="width:65%"></span></div>`)}</div><div data-y style="margin-bottom:18px"></div><div class="grid g21"><section class="card"><header><h3>Panggilan terbaru</h3>${A.can('calls') ? h`<a href="#/calls">Lihat semua</a>` : ''}</header><div class="tw" data-r><div class="body"><span class="sk" style="height:260px"></span></div></div></section><section class="card"><header><h3>Kondisi sistem</h3></header><div class="body" data-i><span class="sk" style="height:180px"></span></div></section></div>`);
  d('cards').then(x => {
    if (!el.isConnected) return;
    const n = x.now, p = x.prev, dl = (a, b) => +b ? `${a - b >= 0 ? '+' : '−'}${num(Math.abs(a - b))} dari ${A.month(x.prev_month)}` : `Selama ${A.month(x.month)}`;
    put($('[data-c]', el), [['Total panggilan', 'phone', num(n.total), dl(n.total, p.total)], ['Panggilan masuk', 'in', num(n.in_first), `${num(n.missed)} tak terjawab`], ['Panggilan keluar', 'out', num(n.out), `Total bicara ${A.durLong(n.out_sec)}`], ['Estimasi biaya', 'money', A.rp(n.cost), 'Tarif IndiHome, panggilan keluar']].map(([l, i, v, s]) => h`<div class="card stat"><div class="l">${icon(i)}${l}</div><div class="v">${v}</div><div class="d">${s}</div></div>`));
    $('.head p', el).textContent += ` · Ringkasan ${A.month(x.month)}`;
  }).catch(e => { put($('[data-c]', el), ''); A.fail(e); });
  $('[data-y]', el).append(A.chartCard({ title: 'Panggilan 12 bulan terakhir', sub: 'Internal, masuk, dan keluar', load: () => d('year'), draw: trendDraw(A) }));
  const R = $('[data-r]', el), I = $('[data-i]', el);
  A.lazy(R, async () => {
    try {
      const { rows } = await d('recent'), c = callCols(A).filter(x => !['ring_sec', 'co'].includes(x.k));
      put(R, rows.length ? h`<table class="t"><thead><tr>${c.map(x => h`<th class="${x.r ? 'r' : ''}">${x.l}</th>`)}</tr></thead><tbody>${rows.map(r => h`<tr>${c.map(x => h`<td class="${x.r ? 'r num' : ''}">${x.f ? x.f(r) : r[x.k]}</td>`)}</tr>`)}</tbody></table>` : h`<div class="empty">${icon('phone')}<b>Belum ada panggilan</b>Mulai dengan menempelkan data dari PABX di menu Impor SMDR.</div>`);
    } catch (e) { put(R, h`<div class="empty">${e.message}</div>`); }
  });
  A.lazy(I, async () => {
    try {
      const x = await d('info'), L = x.last_import, B = x.last_backup;
      const row = (i, t, s, c) => h`<div style="display:flex;gap:12px;margin-bottom:16px"><span class="badge ${c}" style="height:32px;width:32px;padding:0;justify-content:center;flex:none">${icon(i)}</span><div style="min-width:0"><b>${t}</b><div class="small muted">${s}</div></div></div>`;
      put(I, h`${(x.co_down || []).map(r => row('warn', h`CO ${r.co} ${r.status}`, h`Sejak ${A.dt(r.status_since)}${r.status_eta ? `, perkiraan selesai ${A.date(r.status_eta)}` : ''}<br>${r.status_note}${A.can('lines') ? h` <a href="#/lines">Buka</a>` : ''}`, r.status === 'trouble' ? 'bad' : 'warn'))}${L ? row('import', `Impor terakhir ${A.ago(L.created_at)}`, `${num(L.imported)} panggilan, data ${A.date(L.date_from)} – ${A.date(L.date_to)}, oleh ${L.created_by}`, 'info') : row('import', 'Belum ada impor', 'Tempel data SMDR untuk memulai.', '')}
      ${B === undefined ? '' : B ? row('backup', `Backup terakhir ${A.ago(B.created_at)}`, `${A.dt(B.created_at)} · ${A.size(B.size)}`, Date.now() - new Date(B.created_at.replace(' ', 'T')) > 2 * 864e5 ? 'warn' : 'good') : row('backup', 'Belum ada backup', 'Backup harian dibuat otomatis saat aplikasi dipakai.', 'warn')}
      ${!x.anomalies ? '' : x.anomalies.length ? h`${row('shield', 'Anomali perlu ditinjau', h`<a href="#/anomalies">Buka Deteksi Anomali</a>`, 'bad')}${x.anomalies.map(a => h`<div class="small" style="margin:-8px 0 14px 44px">${a.title}<div class="muted">${a.ip} · ${A.ago(a.last_at)}</div></div>`)}` : row('shield', 'Tidak ada anomali baru', 'Akses aplikasi terpantau wajar.', 'good')}`);
    } catch (e) { put(I, h`<div class="empty">${e.message}</div>`); }
  });
}
