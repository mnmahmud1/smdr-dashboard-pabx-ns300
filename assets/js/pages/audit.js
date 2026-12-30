const ACT = { LOGIN: ['Login', 'good'], LOGOUT: ['Logout', ''], LOGIN_FAILED: ['Login gagal', 'bad'], LOCK: ['Login dikunci', 'bad'], READ: ['Buka', ''], CREATE: ['Tambah', 'good'], UPDATE: ['Ubah', 'info'], DELETE: ['Hapus', 'bad'], EXPORT: ['Ekspor', 'warn'], BACKUP: ['Backup', 'info'], RESTORE: ['Restore', 'warn'], DENIED: ['Ditolak', 'bad'] };
export default async function (el, A, q) {
  const { h, $, put, icon, badge } = A, mod = k => k === 'auth' ? 'Login' : A.look.modules[k]?.label || k, act = r => badge(ACT[r.action]?.[0] || r.action, ACT[r.action]?.[1]);
  put(el, h`${A.head('Audit Trail', 'Semua aktivitas di aplikasi. Catatan ini tidak dapat diubah atau dihapus dari aplikasi.')}<section class="card" data-t></section>`);
  const val = v => v == null || v === '' ? h`<i class="muted">kosong</i>` : typeof v === 'object' ? JSON.stringify(v) : v;
  A.table($('[data-t]', el), {
    route: 'audit.list', search: 'Cari pengguna, keterangan, IP…', exports: A.can('audit', 'export') && 'audit.export', initial: q.sid ? { sid: q.sid } : {},
    filters: [{ k: 'start', l: 'Dari tanggal', type: 'date' }, { k: 'end', l: 'Sampai tanggal', type: 'date' }, { k: 'action', l: 'Aksi', options: Object.entries(ACT).map(([k, v]) => [k, v[0]]) }, { k: 'module', l: 'Menu', options: [['auth', 'Login'], ...Object.entries(A.look.modules).map(([k, v]) => [k, v.label])] }, ...(q.sid ? [{ k: 'sid', l: 'Sesi', options: [[q.sid, q.sid.slice(0, 8)]] }] : [])],
    cols: [{ k: 'created_at', l: 'Waktu', sort: true, f: r => h`<span class="nowrap">${A.date(r.created_at)}</span><small>${A.time(r.created_at, 1)}</small>` }, { k: 'username', l: 'Pengguna', sort: true, f: r => h`<b>${r.username}</b>` }, { k: 'action', l: 'Aksi', sort: true, f: act }, { k: 'module', l: 'Menu', sort: true, f: r => mod(r.module) }, { k: 'description', l: 'Keterangan' }, { k: 'ip', l: 'IP & lokasi', sort: true, f: r => h`${r.ip}<small>${r.location}</small>` }, { k: 'device', l: 'Perangkat', f: r => h`<span class="small">${r.device}</span>` }],
    acts: () => h`<button class="ib s" data-act="view" title="Rincian" aria-label="Rincian">${icon('eye', 's')}</button>`,
    on: {
      view: r => {
        const o = JSON.parse(r.old_values || 'null'), n = JSON.parse(r.new_values || 'null'), ks = [...new Set([...Object.keys(o || {}), ...Object.keys(n || {})])];
        A.modal({ title: 'Rincian aktivitas', wide: 1, body: h`<dl class="dl"><dt>Waktu</dt><dd>${A.dt(r.created_at, 1)}</dd><dt>Pengguna</dt><dd>${r.username}</dd><dt>Aksi</dt><dd>${act(r)} ${mod(r.module)}${r.record_id ? ' · data ' + r.record_id : ''}</dd><dt>Keterangan</dt><dd>${r.description}</dd><dt>IP & lokasi</dt><dd>${r.ip} · ${r.location}</dd><dt>Perangkat</dt><dd>${r.device}</dd><dt>ID sesi</dt><dd class="mono">${r.sid?.slice(0, 12) || '–'}</dd></dl>${ks.length ? h`<h3 style="margin:20px 0 8px;font-size:14px">Perubahan data</h3><div class="tw"><table class="t"><thead><tr><th>Kolom</th>${o ? h`<th>Sebelum</th>` : ''}${n ? h`<th>Sesudah</th>` : ''}</tr></thead><tbody>${ks.map(k => h`<tr><td class="mono">${k}</td>${o ? h`<td>${val(o[k])}</td>` : ''}${n ? h`<td>${val(n[k])}</td>` : ''}</tr>`)}</tbody></table></div>` : ''}` });
      },
    },
  });
}
