<?php
// Etiquetas comunes del <head>. Variables: $titulo, $descripcion, $prefijo (ruta hasta la raíz), $sitio, $rutaPagina.
$urlPublica = rtrim((string) ($sitio['url_publica'] ?? ''), '/');
$urlCanonica = $urlPublica !== '' ? $urlPublica . '/' . ltrim((string) ($rutaPagina ?? ''), '/') : '';
?>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($titulo); ?></title>
    <meta name="description" content="<?= e($descripcion); ?>" />
    <meta name="theme-color" content="#12311f" />
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e($prefijo); ?>images/club/escudo-192.png" />
    <link rel="apple-touch-icon" href="<?= e($prefijo); ?>images/club/escudo-192.png" />
    <meta property="og:type" content="website" />
    <meta property="og:locale" content="es_ES" />
    <meta property="og:site_name" content="<?= e($sitio['club']['nombre']); ?>" />
    <meta property="og:title" content="<?= e($titulo); ?>" />
    <meta property="og:description" content="<?= e($descripcion); ?>" />
<?php if ($urlCanonica !== ''): ?>
    <link rel="canonical" href="<?= e($urlCanonica); ?>" />
    <meta property="og:url" content="<?= e($urlCanonica); ?>" />
    <meta property="og:image" content="<?= e($urlPublica); ?>/images/club/escudo-512.png" />
<?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= e($prefijo); ?>styles.css?v=<?= e((string) @filemtime(__DIR__ . '/../../styles.css')); ?>" />
