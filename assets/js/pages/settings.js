export default async function (el, A) {
  const { h, $, put, icon } = A, d = await A.get('settings.get'), ro = !A.can('settings', 'update');
  const G = [
    ['Umum', 'Muncul di dashboard dan laporan.', [{ name: 'company_name', label: 'Nama perusahaan' }, { name: 'site_name', label: 'Lokasi / site' }]],
    ['Pembacaan data PABX', 'Dipakai saat mengimpor dan mengelompokkan panggilan keluar.', [{ name: 'ext_digits', label: 'Jumlah digit ekstensi', type: 'number' }, { name: 'local_area_code', label: 'Kode area lokal', help: 'Nomor dengan kode ini dihitung lokal, selain itu SLJJ.' }]],
    ['Perhitungan biaya', 'Tabel tarif lengkapnya ada di menu Tarif Telepon.', [{ name: 'tariff_ppn', label: 'PPN ditambahkan (%)', type: 'number', help: 'Halaman tarif Telkomsel tidak menyebut PPN. Isi 11 bila tagihan Anda menambahkannya.' }, { name: 'sli_pulse_sec', label: 'Pembulatan SLI (detik)', type: 'number', help: 'Situs hanya mencantumkan harga per menit; 60 = dibulatkan ke menit penuh.' }]],
    ['Keamanan login', 'Lama kunci berlipat dua setiap kali browser yang sama terkunci lagi dalam 24 jam.', [{ name: 'login_max_attempts', label: 'Batas salah password', type: 'number' }, { name: 'login_lock_minutes', label: 'Lama kunci pertama (menit)', type: 'number' }, { name: 'session_idle_minutes', label: 'Keluar otomatis bila diam (menit)', type: 'number' }, { name: 'session_max_hours', label: 'Umur maksimal sesi (jam)', type: 'number' }, { name: 'work_start', label: 'Jam wajar mulai', type: 'time', help: 'Login di luar jam ini dicatat sebagai anomali.' }, { name: 'work_end', label: 'Jam wajar selesai', type: 'time' }]],
    ['Lokasi akses', 'IP kantor tidak punya lokasi di internet, jadi beri nama sendiri per jaringan.', [{ name: 'network_labels', label: 'Nama jaringan', type: 'textarea', wide: 1, rows: 4, cls: 'mono', placeholder: '192.168.1.0/24 = Kantor Gunung Putri\n192.168.2.0/24 = Cabang Surabaya' }, { name: 'geo_lookup', label: 'Cari kota dari IP publik lewat ipwho.is (alamat IP dikirim ke layanan itu)', type: 'toggle', wide: 1 }]],
    ['Recycle Bin', 'Data yang dihapus disimpan dulu di sini.', [{ name: 'trash_keep_days', label: 'Hapus permanen otomatis setelah (hari)', type: 'number', help: 'Isi 0 agar tidak pernah dihapus otomatis.' }]],
    ['Backup', '', [{ name: 'backup_auto', label: 'Backup harian otomatis', type: 'toggle', wide: 1 }, { name: 'backup_keep_days', label: 'Simpan backup otomatis selama (hari)', type: 'number' }]],
  ];
  const dr = ro ? null : await A.get('drafts.get', { key: 'settings' }).then(r => r.draft).catch(() => null), v = { ...d.values, ...dr?.data };
  put(el, h`${A.head('Pengaturan', d.updated ? `Terakhir diubah ${A.dt(d.updated.updated_at, 1)} oleh ${d.updated.updated_by}` : 'Masih memakai nilai awal.')}${dr ? h`<div class="note">${icon('clock')}<div>Perubahan yang belum disimpan dari <b>${A.dt(dr.updated_at)}</b> telah dipulihkan.</div><button class="btn s" data-drop>Buang</button></div>` : ''}<form novalidate>${G.map(([t, s, f]) => h`<section class="card" style="margin-bottom:18px"><header><h3>${t}${s ? h`<small>${s}</small>` : ''}</h3></header><div class="body form2">${f.map(x => A.fieldHtml(x, v[x.name]))}</div></section>`)}${ro ? '' : h`<div class="card commit" style="border:0;border-radius:12px"><span class="saved" data-s></span><span class="sp"></span><button class="btn primary">Simpan pengaturan</button></div>`}</form>`);
  const f = $('form', el); if (ro) { A.$$('[name]', f).forEach(i => i.disabled = true); return; }
  const as = A.autosave('settings', $('[data-s]', el), () => A.collect(f)); f.oninput = () => as.touch();
  if (dr) $('[data-drop]', el).onclick = async () => { await as.discard(); A.reload(); };
  f.onsubmit = async e => {
    e.preventDefault(); A.showErrors(f);
    try { const r = await A.post('settings.save', A.collect(f)); await as.discard(); if (r.changed) $('.head p', el).textContent = `Terakhir diubah ${A.dt(r.updated_at, 1)} oleh ${r.updated_by}`; $('.note', el)?.remove(); A.toast(r.changed ? `${r.changed} pengaturan disimpan.` : 'Tidak ada yang berubah.'); }
    catch (x) { if (x.fields) { A.showErrors(f, x.fields); $('.in.err', f)?.focus(); } else A.fail(x); }
  };
  return () => as.stop();
}
