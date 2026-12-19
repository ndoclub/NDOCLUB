<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?> | <?= e(app_name()) ?></title>
<meta name="theme-color" content="#F5F3EE">
<?php if (!empty($allowDark)): ?>
<meta name="color-scheme" content="light dark">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
<?php else: ?>
<meta name="color-scheme" content="light">
<?php endif; ?>
<link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="No Days Off">
<link rel="preload" href="<?= e(asset('fonts/archivo-black.woff')) ?>" as="font" type="font/woff" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<meta name="base-path" content="<?= e(BASE_PATH) ?>">
