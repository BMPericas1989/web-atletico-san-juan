<?php
declare(strict_types=1);

// Página de un equipo. La incluye categorias/<slug>/index.php después de definir $slug.
// La clasificación, los partidos y la jornada se cargan desde api/competicion.php.

require __DIR__ . '/../inicializar.php';

/** @var string $slug */
if (!isset($equipos[$slug])) {
    header('Location: ../../');
    exit;
}

$equipo = $equipos[$slug];
$prefijo = '../../';
$rutaPagina = ruta_equipo($slug);
$resumen = obtener_resumen_portada($slug);
$competicion = (string) ($resumen['competicion'] ?? '');
$titulo = $equipo['nombre'] . ' | ' . $sitio['club']['nombre'];
$descripcion = $competicion !== ''
    ? "Clasificación, resultados y próximo partido del {$sitio['club']['nombre']} {$equipo['nombre']} en {$competicion}."
    : "Clasificación, resultados y próximo partido del {$sitio['club']['nombre']} {$equipo['nombre']}.";
$iconos = $prefijo . 'images/futboltenerife/iconos';

$datosRapidos = [];
foreach ($equipo['cuerpo_tecnico'] as $cargo => $persona) {
    $datosRapidos[$cargo] = $persona;
}
if ($equipo['entrenos'] !== '') {
    $datosRapidos['Entrenos'] = $equipo['entrenos'];
}
$datosRapidos['Campo habitual'] = $sitio['club']['campo'];
$correoContacto = $equipo['contacto'] !== '' ? $equipo['contacto'] : $sitio['club']['correo'];
?>
<!DOCTYPE html>
<html lang="es">
  <head>
<?php require __DIR__ . '/cabecera-html.php'; ?>
    <script defer src="<?= e($prefijo); ?>categorias-menu.js?v=<?= e((string) @filemtime(__DIR__ . '/../../categorias-menu.js')); ?>"></script>
    <script defer src="<?= e($prefijo); ?>categorias-dinamicas.js?v=<?= e((string) @filemtime(__DIR__ . '/../../categorias-dinamicas.js')); ?>"></script>
  </head>
  <body
    class="body-equipo"
    data-api-competicion="<?= e($prefijo . 'api/competicion.php?slug=' . rawurlencode($slug)); ?>"
    data-raiz="<?= e($prefijo); ?>"
    data-competition-mode="<?= e($equipo['modo']); ?>"
  >
    <a class="skip-link" href="#contenido-principal">Saltar al contenido principal</a>

    <header class="cabecera-equipo">
      <section class="identidad-equipo">
        <a href="<?= e($prefijo); ?>" aria-label="Ir al inicio">
          <img src="<?= e($prefijo); ?>images/club/escudo-192.png" alt="Escudo del Atlético San Juan" width="96" height="96" />
        </a>
        <div>
          <h1><?= e($equipo['nombre']); ?></h1>
          <p id="subtitulo-competicion"><?= e($competicion !== '' ? $competicion : 'Temporada en curso'); ?></p>
        </div>
      </section>

      <button class="boton-menu boton-menu-equipo" id="boton-menu-equipo" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="navegacion-equipo">
        <span></span><span></span><span></span>
      </button>

      <nav class="navegacion-equipo" id="navegacion-equipo" aria-label="Secciones del equipo">
        <a href="#resumen">Resumen</a>
        <a href="#clasificacion">Clasificación</a>
        <a href="#partidos">Partidos</a>
        <details class="nav-desplegable nav-desplegable-equipo">
          <summary>Categorías</summary>
          <div class="menu-categorias menu-categorias-equipo">
            <?php foreach ($equipos as $slugEnlace => $equipoEnlace): ?>
              <a href="<?= e($prefijo . ruta_equipo($slugEnlace)); ?>"<?= $slugEnlace === $slug ? ' aria-current="page"' : ''; ?>><?= e($equipoEnlace['nombre']); ?></a>
            <?php endforeach; ?>
          </div>
        </details>
        <a class="enlace-utilidad-menu enlace-volver-menu" href="<?= e($prefijo); ?>">Volver al inicio</a>
      </nav>

      <a class="volver-inicio" href="<?= e($prefijo); ?>">Volver al inicio</a>
    </header>

    <main class="contenido-equipo" id="contenido-principal">
      <section class="hero-equipo" id="resumen">
        <article class="panel-equipo">
          <p class="etiqueta-equipo">Equipo</p>
          <h2><?= e($sitio['club']['nombre'] . ' ' . $equipo['nombre']); ?></h2>
          <?php if ($equipo['descripcion'] !== ''): ?>
            <p class="descripcion-equipo"><?= e($equipo['descripcion']); ?></p>
          <?php endif; ?>

          <section class="resumen-equipo" aria-label="Resumen del equipo">
            <article><strong id="resumen-posicion">-</strong><p>Posición actual</p></article>
            <article><strong id="resumen-puntos">-</strong><p>Puntos</p></article>
            <article><strong id="resumen-jugados">-</strong><p>Partidos jugados</p></article>
          </section>

          <section class="franja-equipo">
            <div class="franja-columna">
              <article>
                <span>Racha actual</span>
                <div id="racha-actual" class="racha-resumen">Cargando…</div>
              </article>
              <div class="leyenda-racha" aria-label="Leyenda de resultados">
                <span><img src="<?= e($iconos); ?>/ganados.png" alt="" width="18" height="18" /> Victoria</span>
                <span><img src="<?= e($iconos); ?>/empatados.png" alt="" width="18" height="18" /> Empate</span>
                <span><img src="<?= e($iconos); ?>/perdidos.png" alt="" width="18" height="18" /> Derrota</span>
              </div>
            </div>
            <article>
              <span>Balance general</span>
              <strong id="balance-general">Cargando…</strong>
            </article>
          </section>
        </article>

        <aside class="panel-equipo-secundario" id="horarios">
          <p class="etiqueta-equipo">Datos rápidos</p>
          <h2>El equipo</h2>
          <dl class="datos-rapidos">
            <?php foreach ($datosRapidos as $etiqueta => $valor): ?>
              <div><dt><?= e((string) $etiqueta); ?></dt><dd><?= e((string) $valor); ?></dd></div>
            <?php endforeach; ?>
            <div><dt>Contacto</dt><dd><a href="mailto:<?= e($correoContacto); ?>"><?= e($correoContacto); ?></a></dd></div>
          </dl>
        </aside>
      </section>

      <section class="tabla-clasificacion" id="clasificacion">
        <p class="etiqueta-equipo">Competición</p>
        <h2>Clasificación</h2>

        <div class="clasificacion-vistas" role="group" aria-label="Cambiar vista de competición">
          <button type="button" class="boton-vista-clasificacion activa" data-view="clasificacion" aria-pressed="true">Clasificación</button>
          <button type="button" class="boton-vista-clasificacion" data-view="jornada" aria-pressed="false">Resultados de la jornada</button>
        </div>

        <?php if ($equipo['modo'] === 'regional'): ?>
          <div class="leyenda-regional" aria-label="Leyenda de posiciones regional">
            <span class="leyenda-regional-item leyenda-regional-item--ascenso">Verde: Ascenso directo</span>
            <span class="leyenda-regional-item leyenda-regional-item--promocion">Gris: Promoción de ascenso</span>
            <span class="leyenda-regional-item leyenda-regional-item--condicionado">Azul: Posible promoción / plaza condicionada</span>
            <span class="leyenda-regional-item leyenda-regional-item--descenso">Rojo: Descenso</span>
          </div>
        <?php endif; ?>

        <div class="clasificacion-paneles">
          <div class="tabla-scroll" id="panel-clasificacion">
            <div class="encabezado-tabla-jornadas">
              <div>
                <p class="etiqueta-equipo">Clasificación</p>
                <h3 id="clasificacion-jornada-titulo">Cargando jornada</h3>
              </div>
              <div class="controles-jornada">
                <button type="button" class="boton-cambiar-jornada" data-cambio="-1">Jornada anterior</button>
                <span class="estado-jornada-seleccionada" id="clasificacion-jornada-estado" aria-live="polite">-</span>
                <button type="button" class="boton-cambiar-jornada" data-cambio="1">Siguiente jornada</button>
              </div>
            </div>
            <table>
              <thead>
                <tr>
                  <th scope="col">Pos</th>
                  <th scope="col">Equipo</th>
                  <th scope="col" class="columna-movil">Mov</th>
                  <th scope="col" class="columna-escritorio">Mov</th>
                  <th scope="col" class="columna-escritorio">Racha</th>
                  <th scope="col">Pts</th>
                  <th scope="col">PJ</th>
                  <th scope="col" class="columna-escritorio">G</th>
                  <th scope="col" class="columna-escritorio">E</th>
                  <th scope="col" class="columna-escritorio">P</th>
                  <th scope="col" class="columna-escritorio">GF</th>
                  <th scope="col" class="columna-escritorio">GC</th>
                  <th scope="col" class="columna-escritorio">Dif</th>
                </tr>
              </thead>
              <tbody id="clasificacion-body"></tbody>
            </table>
          </div>

          <section class="panel-jornada" id="panel-jornada" hidden aria-live="polite">
            <div class="encabezado-jornada">
              <div>
                <p class="etiqueta-equipo">Resultados</p>
                <h3 id="jornada-actual-titulo">Cargando jornada</h3>
              </div>
              <div class="controles-jornada">
                <button type="button" class="boton-cambiar-jornada" data-cambio="-1">Jornada anterior</button>
                <span class="estado-jornada-seleccionada" id="resultados-jornada-estado">-</span>
                <button type="button" class="boton-cambiar-jornada" data-cambio="1">Siguiente jornada</button>
              </div>
            </div>
            <p class="subtitulo-jornada" id="jornada-actual-subtitulo"></p>
            <div class="lista-resultados-jornada" id="resultados-jornada"></div>
          </section>
        </div>
        <p class="nota-equipo" id="nota-clasificacion">Datos oficiales de la Federación Tinerfeña de Fútbol.</p>
      </section>

      <section class="grid-equipos" id="partidos">
        <article class="bloque-equipo" id="ultimo-partido">
          <p class="etiqueta-equipo">Último partido</p>
          <h2 id="ultimo-rival">Cargando…</h2>
          <div class="partido-destacado">
            <div class="marcador marcador-ultimo-partido">
              <span id="ultimo-local-abbr">-</span>
              <strong id="ultimo-marcador">-</strong>
              <span id="ultimo-visitante-abbr">-</span>
            </div>
            <p id="ultimo-lectura"></p>
          </div>
          <dl class="info-lista">
            <div><dt>Fecha</dt><dd id="ultimo-fecha">-</dd></div>
            <div><dt>Resultado</dt><dd id="ultimo-resultado">-</dd></div>
            <div><dt>Partido</dt><dd id="ultimo-resumen">-</dd></div>
          </dl>
        </article>

        <article class="bloque-equipo" id="siguiente-partido">
          <p class="etiqueta-equipo">Siguiente partido</p>
          <h2 id="siguiente-rival">Cargando…</h2>
          <div class="partido-destacado">
            <strong id="siguiente-fecha">-</strong>
            <p id="siguiente-contexto"></p>
          </div>
          <dl class="info-lista">
            <div><dt>Condición</dt><dd id="siguiente-condicion">-</dd></div>
            <div><dt>Rival</dt><dd id="siguiente-rival-detalle">-</dd></div>
            <div><dt>Campo</dt><dd id="siguiente-estado">-</dd></div>
          </dl>
        </article>
      </section>
    </main>

<?php $claseFooter = 'footer-equipo'; require __DIR__ . '/pie.php'; ?>
  </body>
</html>
