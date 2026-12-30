export default async function (el, A, q) {
  const { h, $, $$, put, icon, badge, num } = A, u = A.can('tariffs', 'update'), c = A.can('tariffs', 'create'), d = A.can('tariffs', 'delete');
  const info = await A.get('tariffs.info'), n2 = v => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(+v), rp = v => 'Rp ' + n2(v);
  const KIND = { lokal: 'Lokal', sljj: 'Interlokal', seluler: 'Seluler' }, DAY = { semua: 'Setiap hari', kerja: 'Senin–Sabtu', libur: 'Minggu & libur' }, G = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII'];
  const GD = ['', 'I (di bawah Rp5.000)', 'II (Rp5.001–7.500)', 'III (Rp7.501–10.000)', 'IV (Rp10.001–30.000)', 'V (di atas Rp30.000)', 'VI (satelit)', 'VII (layanan khusus)'];
  const pulse = s => s % 60 ? (s > 60 ? n2(s / 60) + ' menit' : s + ' detik') : s / 60 + ' menit', zone = r => r.km_to == null ? `> ${n2(r.km_from)} km` : `${+r.km_from ? '> ' : ''}${n2(r.km_from)}–${n2(r.km_to)} km`;
  const now = new Date(), at = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}T10:00`;
  put(el, h`${A.head('Tarif Telepon', `Tarif IndiHome dari telkomsel.com/indihome/telepon.${info.updated ? ` Terakhir diubah ${A.dt(info.updated.updated_at)} oleh ${info.updated.updated_by}.` : ''}`)}
  ${info.untariffed ? h`<div class="note warn">${icon('warn')}<div><b>${num(info.untariffed)} panggilan keluar belum bertarif</b> karena nomor tujuannya tidak cocok dengan tabel, jadi dihitung Rp 0.${A.can('calls') ? h` <a href="#/calls?untariffed=1">Lihat panggilannya</a>` : ''}</div></div>` : ''}
  <section class="card" style="margin-bottom:18px"><header><h3>Cek tarif<small>Lihat cara biaya sebuah panggilan dihitung</small></h3></header><div class="body"><form class="acts" style="align-items:flex-end" data-chk><label>Nomor tujuan<input class="in" name="number" value="0215550123" style="width:190px" inputmode="tel"></label><label>Waktu<input class="in" type="datetime-local" name="at" value="${at}" style="width:210px"></label><label>Durasi (detik)<input class="in" type="number" min="1" name="sec" value="180" style="width:110px"></label><button class="btn primary">Hitung</button></form><div data-res style="margin-top:14px"></div></div></section>
  <div class="tabs">${[['tariffrules', 'Lokal, interlokal, seluler'], ['tariffsli', 'SLI per grup'], ['areas', 'Jarak kode area'], ['holidays', 'Hari libur']].map(([k, l], i) => h`<button data-k="${k}" class="${i ? '' : 'on'}">${l}</button>`)}</div><div data-hint></div><section class="card" data-t></section>`);
  const f = $('[data-chk]', el), R = $('[data-res]', el);
  f.onsubmit = async e => {
    e.preventDefault();
    try {
      const r = await A.get('tariffs.check', A.collect(f));
      put(R, h`<div class="note ${r.tariff.startsWith('Tanpa') ? 'warn' : 'good'}" style="margin:0">${icon(r.tariff.startsWith('Tanpa') ? 'warn' : 'money')}<div><b style="font-size:18px">${rp(r.cost)}</b><br>${r.tariff}${r.pulses ? h`<div class="small muted">${num(r.pulses)} pulsa × ${rp(r.per_pulse)} (tiap pulsa ${pulse(r.pulse_sec)}, ${r.rate})${r.ppn ? ` + PPN ${r.ppn}%` : ''}${r.holiday ? ' · hari Minggu/libur' : ''}</div>` : ''}</div></div>`);
    } catch (x) { put(R, h`<div class="note bad" style="margin:0">${icon('warn')}<div>${x.message}</div></div>`); }
  };
  const done = r => { t.load(); A.toast(`Biaya ${num(r?.recalculated || 0)} panggilan dihitung ulang.`, 'info'); };
  const acts = (e, x) => () => h`${e ? h`<button class="ib s" data-act="edit" title="Ubah" aria-label="Ubah">${icon('edit', 's')}</button>` : ''}${x ? h`<button class="ib s" data-act="del" title="Hapus" aria-label="Hapus">${icon('trash', 's')}</button>` : ''}`;
  const del = (route, name) => async r => { if (await A.confirm({ title: `Hapus ${name(r)}?`, text: 'Biaya panggilan yang memakai data ini akan dihitung ulang. Data masuk ke Recycle Bin dan bisa dipulihkan.', danger: 1, ok: 'Hapus', run: () => A.post(route + '.delete', { ids: [r.id] }) })) t.load(); };
  const upd = { k: 'updated_at', l: 'Terakhir diubah', sort: true, f: A.updated };
  const form = (route, title, fields, def) => r => A.form({ title: r ? 'Ubah ' + title : 'Tambah ' + title, route: route + '.save', draft: route, data: r || def || {}, onsaved: done, fields });
  const years = [-1, 0, 1].map(i => String(now.getFullYear() + i));
  const T = {
    tariffrules: {
      hint: 'Harga per pulsa dipakai untuk lokal; interlokal dan seluler memakai harga per menit yang dibagi menurut durasi per pulsa. Setiap pulsa yang terpakai sebagian dihitung penuh.',
      edit: r => A.form({ title: 'Ubah tarif', sub: '', route: 'tariffrules.save', draft: 'tariffrules', data: { ...r, price: String(+r.price).replace('.', ',') }, onsaved: done, fields: [{ type: 'html', html: h`<dl class="dl" style="margin-bottom:18px"><dt>Jenis</dt><dd>${KIND[r.kind]}</dd><dt>Hari</dt><dd>${DAY[r.days]}</dd><dt>Jarak</dt><dd>${zone(r)}</dd><dt>Pukul</dt><dd>${r.time_from}–${r.time_to}</dd></dl>` }, { name: 'pulse_sec', label: 'Durasi per pulsa (detik)', type: 'number', required: 1 }, { name: 'price', label: `Harga per ${r.unit} (Rp)`, required: 1 }, { name: 'note', label: 'Catatan', wide: 1, max: 200 }] }),
      o: { search: 'Cari harga, jam…', filters: [{ k: 'kind', l: 'Jenis', options: Object.entries(KIND) }, { k: 'days', l: 'Hari', options: Object.entries(DAY) }], cols: [{ k: 'kind', l: 'Jenis', f: r => h`<b>${KIND[r.kind]}</b>${r.note ? h`<small>${r.note}</small>` : ''}` }, { k: 'days', l: 'Hari', f: r => DAY[r.days] }, { k: 'km_from', l: 'Jarak', sort: true, f: r => h`<span class="nowrap">${zone(r)}</span>` }, { k: 'time_from', l: 'Pukul', sort: true, f: r => h`<span class="nowrap num">${r.time_from}–${r.time_to}</span>` }, { k: 'pulse_sec', l: 'Durasi per pulsa', r: 1, sort: true, f: r => pulse(r.pulse_sec) }, { k: 'price', l: 'Harga', r: 1, sort: true, f: r => h`<span class="nowrap">${rp(r.price)}/${r.unit}</span>` }, upd], acts: acts(u, 0) },
    },
    tariffsli: {
      hint: `Kode terpanjang yang cocok dipakai, dihitung per ${info.sli_pulse === 60 ? 'menit' : info.sli_pulse + ' detik'}. Baris nonaktif berasal dari Grup VII yang kodenya sama atau menimpa seluruh kode umum negara; aktifkan bila tagihan Anda memang memakai tarif itu.`, add: 'Tambah tujuan',
      edit: r => form('tariffsli', 'tujuan SLI', [{ name: 'grp', label: 'Grup', type: 'select', required: 1, options: GD.slice(1).map((x, i) => [i + 1, x]) }, { name: 'price', label: 'Tarif per menit (Rp)', required: 1 }, { name: 'name', label: 'Tujuan', required: 1, wide: 1, max: 100 }, { name: 'prefixes', label: 'Kode negara / awalan', type: 'textarea', required: 1, wide: 1, max: 1000, help: 'Pisahkan dengan koma, tanpa 007 atau 01017.' }, { name: 'is_active', label: 'Dipakai dalam perhitungan', type: 'toggle', wide: 1 }], { is_active: 1 })(r && { ...r, price: String(+r.price).replace('.', ',') }), del: del('tariffsli', r => r.name),
      o: { search: 'Cari negara atau kode…', filters: [{ k: 'grp', l: 'Grup', options: GD.slice(1).map((x, i) => [i + 1, x]) }, { k: 'active', l: 'Status', options: [['1', 'Dipakai'], ['0', 'Nonaktif']] }], cols: [{ k: 'grp', l: 'Grup', sort: true, f: r => badge('Grup ' + G[r.grp], 'info') }, { k: 'name', l: 'Tujuan', sort: true, f: r => h`<b>${r.name}</b>` }, { k: 'prefixes', l: 'Kode', f: r => h`<span class="num" title="${r.prefixes}">${r.prefixes.length > 44 ? r.prefixes.slice(0, 42) + '…' : r.prefixes.replaceAll(',', ', ')}</span>` }, { k: 'price', l: 'Tarif/menit', r: 1, sort: true, f: r => h`<span class="nowrap">${rp(r.price)}</span>` }, { k: 'is_active', l: 'Status', f: r => r.is_active ? badge('Dipakai', 'good') : badge('Nonaktif') }, upd], acts: acts(u, d) },
    },
    areas: {
      hint: 'Data PABX tidak memuat jarak, jadi jarak diperkirakan garis lurus dari Gunung Putri ke pusat kota kode area. Nomor seluler tidak menunjukkan lokasi dan dianggap 0–30 km (awalan 08). Sesuaikan bila berbeda dengan tagihan.', add: 'Tambah awalan',
      edit: form('areas', 'jarak kode area', [{ name: 'prefix', label: 'Awalan nomor', required: 1, placeholder: '021879', max: 15, help: 'Awalan terpanjang yang cocok dipakai.' }, { name: 'km', label: 'Jarak (km)', required: 1, max: 6 }, { name: 'name', label: 'Wilayah', required: 1, wide: 1, max: 100 }]), del: del('areas', r => 'awalan ' + r.prefix),
      o: { search: 'Cari kode atau kota…', cols: [{ k: 'prefix', l: 'Awalan', sort: true, f: r => h`<b class="num">${r.prefix}</b>` }, { k: 'name', l: 'Wilayah', sort: true }, { k: 'km', l: 'Jarak', r: 1, sort: true, f: r => n2(r.km) + ' km' }, upd], acts: acts(u, d) },
    },
    holidays: {
      hint: 'Hari Minggu otomatis memakai tarif libur. Tambahkan libur nasional tahun berikutnya di sini.', add: 'Tambah hari libur',
      edit: form('holidays', 'hari libur', [{ name: 'hdate', label: 'Tanggal', type: 'date', required: 1 }, { name: 'name', label: 'Nama hari libur', required: 1, max: 100 }]), del: del('holidays', r => r.name),
      o: { search: 'Cari hari libur…', filters: [{ k: 'year', l: 'Tahun', options: years.map(y => [y, y]) }], cols: [{ k: 'hdate', l: 'Tanggal', sort: true, f: r => h`<b class="nowrap">${A.date(r.hdate)}</b>` }, { k: 'name', l: 'Hari libur', sort: true }, upd], acts: acts(u, d) },
    },
  };
  let t;
  const show = k => {
    const x = T[k]; $$('.tabs button', el).forEach(b => b.classList.toggle('on', b.dataset.k === k));
    put($('[data-hint]', el), h`<div class="note">${icon('info')}<div>${x.hint}</div>${x.add && c ? h`<button class="btn s" data-add>${icon('plus', 's')}${x.add}</button>` : ''}</div>`);
    const a = $('[data-add]', el); if (a) a.onclick = () => x.edit();
    const n = A.node(h`<section class="card" data-t></section>`); $('[data-t]', el).replaceWith(n); t = A.table(n, { route: k + '.list', on: { edit: x.edit, del: x.del }, ...x.o });
  };
  $('.tabs', el).onclick = e => { const b = e.target.closest('[data-k]'); if (b) show(b.dataset.k); };
  show(T[q.tab] ? q.tab : 'tariffrules');
}
