// Dijalankan sebelum halaman tampil supaya tema tidak berkedip.
(function () {
  var g = function (k) { try { return localStorage.getItem('smdr.' + k); } catch (e) { return null; } };
  var t = g('theme') || 'system', r = document.documentElement;
  r.dataset.theme = t === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : t;
  r.dataset.accent = g('accent') || 'jpc';
  if (g('sidebar') === 'mini') r.dataset.sidebar = 'mini';
})();
