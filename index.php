<?php
require __DIR__ . '/app/bootstrap.php';
Security::headers();
header('Cache-Control: no-cache');
$v = max(array_map('filemtime', array_merge([__FILE__], glob(__DIR__ . '/assets/js/*.js'), glob(__DIR__ . '/assets/js/pages/*.js'), glob(__DIR__ . '/assets/css/*.css'))));
?><!doctype html>
<html lang="id" data-v="<?= $v ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>SMDR PABX</title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<script src="assets/js/boot.js?v=<?= $v ?>"></script>
<link rel="stylesheet" href="assets/css/app.css?v=<?= $v ?>">
</head>
<body>
<div id="app"><div class="splash"><span class="spinner"></span><p>Memuat aplikasi…</p></div></div>
<div id="layers"></div>
<div id="toasts" role="status" aria-live="polite"></div>
<noscript>Aplikasi ini memerlukan JavaScript.</noscript>
<script type="module" src="assets/js/app.js?v=<?= $v ?>"></script>
</body>
</html>
