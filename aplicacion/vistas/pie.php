<?php
// Pie de página común. Variables: $prefijo, $sitio, $claseFooter.
$iconosRedes = [
    'Facebook' => '<path d="M8.94 6.5V4.75c0-.5.33-.62.56-.62h1.42V1.5H8.97C6.73 1.5 6.2 3.18 6.2 4.64V6.5H4.75V9.4H6.2V14.5h2.74V9.4h1.84l.26-2.9H8.94Z"/>',
    'X' => '<path d="M9.78 6.77 14.73 1h-1.17L9.26 6.02 5.82 1H1.88l5.19 7.56L1.88 14.6h1.17l4.53-5.24 3.6 5.24h3.94L9.78 6.77Zm-1.6 1.85-.52-.74L3.5 1.93h1.8l3.36 4.81.52.74 4.36 6.24h-1.8L8.18 8.62Z"/>',
    'YouTube' => '<path d="M8.05 2.05c1.97 0 3.95.06 5.91.23.53.05.98.42 1.11.94.29 1.11.29 2.31.29 3.49s0 2.38-.29 3.49a1.3 1.3 0 0 1-1.11.94c-1.96.17-3.94.23-5.91.23-1.97 0-3.95-.06-5.91-.23a1.3 1.3 0 0 1-1.11-.94A13.6 13.6 0 0 1 .74 6.71c0-1.18 0-2.38.29-3.49.13-.52.58-.89 1.11-.94 1.96-.17 3.94-.23 5.91-.23Zm-1.26 2.6v4.12l3.58-2.06-3.58-2.06Z"/>',
    'Instagram' => '<path d="M8 3.39A4.61 4.61 0 1 0 8 12.6a4.61 4.61 0 0 0 0-9.21Zm0 7.6A2.99 2.99 0 1 1 8 5a2.99 2.99 0 0 1 0 5.98Zm4.7-7.79a1.08 1.08 0 1 0 0 2.16 1.08 1.08 0 0 0 0-2.16Zm1.89 1.1c-.04-.8-.22-1.52-.8-2.1-.58-.58-1.3-.76-2.1-.8C10.83 1.36 10.56 1.35 8 1.35c-2.56 0-2.83.01-3.69.05-.8.04-1.52.22-2.1.8-.58.58-.76 1.3-.8 2.1C1.37 5.17 1.35 5.44 1.35 8c0 2.56.02 2.83.05 3.69.04.8.22 1.52.8 2.1.58.58 1.3.76 2.1.8.86.04 1.13.05 3.69.05 2.56 0 2.83-.02 3.69-.05.8-.04 1.52-.22 2.1-.8.58-.58.76-1.3.8-2.1.04-.86.05-1.13.05-3.69 0-2.56-.01-2.83-.05-3.69Zm-1.93 8.96c-.17.43-.5.76-.93.93-.65.26-2.18.2-3.73.2-1.55 0-3.08.06-3.73-.2a1.57 1.57 0 0 1-.93-.93c-.26-.65-.2-2.18-.2-3.73 0-1.55-.06-3.08.2-3.73.17-.43.5-.76.93-.93.65-.26 2.18-.2 3.73-.2 1.55 0 3.08-.06 3.73.2.43.17.76.5.93.93.26.65.2 2.18.2 3.73 0 1.55.06 3.08-.2 3.73Z"/>',
];
$redes = array_filter($sitio['redes'] ?? [], static fn ($url): bool => is_string($url) && str_starts_with($url, 'https://'));
?>
    <footer class="<?= e($claseFooter ?? 'pie'); ?>" id="contacto">
      <div class="columnas-pie<?= ($claseFooter ?? 'pie') === 'footer-equipo' ? ' columnas-pie-equipo' : ''; ?>">
        <div class="bloque-pie bloque-pie-izquierda">
          <h3>Club</h3>
          <p><?= e($sitio['club']['nombre']); ?> · desde <?= e((string) $sitio['club']['fundacion']); ?></p>
          <p>Campo <?= e($sitio['club']['campo']); ?>, <?= e($sitio['club']['ubicacion']); ?></p>
<?php if ($redes !== []): ?>
          <div class="iconos-redes-pie" aria-label="Redes sociales del club">
<?php foreach ($redes as $red => $url): ?>
            <a href="<?= e($url); ?>" aria-label="<?= e($red); ?>" target="_blank" rel="noopener"><svg viewBox="0 0 16 16" aria-hidden="true"><?= $iconosRedes[$red] ?? ''; ?></svg></a>
<?php endforeach; ?>
          </div>
<?php endif; ?>
        </div>
        <div class="bloque-pie bloque-pie-patrocinador">
          <h3>Patrocinador principal</h3>
          <div class="caja-logo-patrocinador">
            <img class="logo-patrocinador-pie" src="<?= e($prefijo . $sitio['club']['patrocinador_principal']['imagen']); ?>" alt="Logo de <?= e($sitio['club']['patrocinador_principal']['nombre']); ?>" loading="lazy" width="320" height="157" />
          </div>
        </div>
        <div class="bloque-pie bloque-pie-mapa">
          <h3>Ubicación</h3>
          <div class="mapa-pie">
            <iframe
              title="Mapa del campo del Atlético San Juan en María Jiménez"
              src="https://www.google.com/maps?q=Campo%20de%20F%C3%BAtbol%20Mar%C3%ADa%20Jim%C3%A9nez%2C%20Santa%20Cruz%20de%20Tenerife&z=16&output=embed"
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
            ></iframe>
          </div>
        </div>
        <div class="bloque-pie bloque-pie-contacto">
          <div class="contacto-pie">
            <h3>Contacto</h3>
            <p><a href="mailto:<?= e($sitio['club']['correo']); ?>"><?= e($sitio['club']['correo']); ?></a></p>
          </div>
        </div>
      </div>
      <p class="firma-web">© <?= e(date('Y')); ?> <?= e($sitio['club']['nombre']); ?> · Datos de competición: Federación Tinerfeña de Fútbol · <?= e($sitio['creditos']['texto']); ?> - <a href="mailto:<?= e($sitio['creditos']['correo']); ?>"><?= e($sitio['creditos']['correo']); ?></a></p>
    </footer>
