export default async function (el, A) {
  const { h, $, $$, put, icon, badge } = A, M = 'roles', c = A.can(M, 'create'), u = A.can(M, 'update'), d = A.can(M, 'delete'), N = { read: 'Lihat', create: 'Tambah', update: 'Ubah', delete: 'Hapus', export: 'Ekspor' }, mods = A.look.modules;
  put(el, h`${A.head('Hak Akses', 'Tentukan menu dan tindakan yang boleh dilakukan tiap peran.', c ? h`<button class="btn primary" data-new>${icon('plus', 's')}Tambah peran</button>` : '')}<section class="card" data-t></section>`);
  const parse = r => typeof r?.permissions === 'string' ? JSON.parse(r.permissions) : r?.permissions || {};
  const read = f => { const o = {}; $$('[data-pm]:checked', f).forEach(x => (o[x.dataset.pm] ??= []).push(x.value)); return { permissions: o }; };
  const grid = () => h`<b>Izin per menu</b><small class="e" data-err="permissions" style="display:block;color:var(--bad)"></small><div class="tw"><table class="perm"><thead><tr><th>Menu</th>${Object.values(N).map(x => h`<th>${x}</th>`)}</tr></thead><tbody>${Object.entries(mods).map(([m, v]) => h`<tr><td>${v.label}</td>${Object.keys(N).map(a => h`<td>${v.actions.includes(a) ? h`<input type="checkbox" class="ck" data-pm="${m}" value="${a}" ${A.can(m, a) ? '' : 'disabled'} aria-label="${v.label}: ${N[a]}">` : ''}</td>`)}</tr>`)}</tbody></table></div><p class="small muted" style="margin-top:10px">Impor SMDR: Hapus = membatalkan impor. Backup & Restore: Ubah = memulihkan data. Recycle Bin: Ubah = memulihkan, Hapus = menghapus permanen; keduanya juga membutuhkan izin hapus di menu asal datanya.</p>`;
  const edit = r => A.form({
    title: r ? 'Ubah peran' : 'Tambah peran', route: M + '.save', draft: M, data: r || {}, onsaved: () => { t.load(); A.lookups(true); }, extra: read,
    fields: [{ name: 'name', label: 'Nama peran', required: 1, max: 60 }, { name: 'description', label: 'Keterangan', max: 200 }, { type: 'html', html: grid() }],
    setup: (f, cur) => {
      const p = parse(cur); $$('[data-pm]', f).forEach(x => x.checked = !!p[x.dataset.pm]?.includes(x.value));
      f.addEventListener('change', e => { const m = e.target.dataset?.pm; if (!m) return; const g = $$(`[data-pm="${m}"]`, f), rd = g.find(x => x.value === 'read'); if (e.target === rd && !rd.checked) g.forEach(x => x.checked = false); else if (e.target.checked) rd.checked = true; });
    },
  });
  const t = A.table($('[data-t]', el), {
    route: M + '.list', search: 'Cari peran…', cols: [{ k: 'name', l: 'Peran', sort: true, f: r => h`<b>${r.name}</b><small>${r.description || ''}</small>` }, { k: 'permissions', l: 'Menu yang dapat dibuka', f: r => r.is_super ? badge('Semua menu', 'info') : h`<span style="display:flex;gap:4px;flex-wrap:wrap">${Object.keys(parse(r)).map(m => badge(mods[m]?.label || m))}</span>` }, { k: 'users', l: 'Pengguna', r: 1, sort: true }, { k: 'updated_at', l: 'Terakhir diubah', sort: true, f: A.updated }],
    acts: r => r.is_super ? '' : h`${u ? h`<button class="ib s" data-act="edit" title="Ubah" aria-label="Ubah">${icon('edit', 's')}</button>` : ''}${d ? h`<button class="ib s" data-act="del" title="Hapus" aria-label="Hapus">${icon('trash', 's')}</button>` : ''}`,
    on: { edit, del: async r => { if (await A.confirm({ title: `Hapus peran ${r.name}?`, text: 'Peran yang masih dipakai pengguna tidak dapat dihapus. Data masuk ke Recycle Bin dan bisa dipulihkan.', danger: 1, ok: 'Hapus', run: () => A.post(M + '.delete', { ids: [r.id] }) })) t.load(); } },
  });
  if (c) $('[data-new]', el).onclick = () => edit();
}
