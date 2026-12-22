<?php
declare(strict_types=1);

// Página principal del club.
require __DIR__ . '/aplicacion/inicializar.php';

$anosHistoria = (int) date('Y') - (int) $sitio['club']['fundacion'];
$titulo = $sitio['club']['nombre'] . ' | Club de fútbol de María Jiménez';
$descripcion = $sitio['club']['descripcion'];
$prefijo = '';
$rutaPagina = '';

// Próximo partido de cada equipo, para las tarjetas de la portada.
$resumenes = [];
foreach ($equipos as $slug => $equipo) {
    $resumenes[$slug] = obtener_resumen_portada($slug);
}

function texto_proximo_partido(?array $resumen, string $nombreEquipo, bool $conNombre): string
{
    $prefijoEquipo = $conNombre ? "{$nombreEquipo}: " : '';
    $partido = $resumen['siguiente'] ?? null;
    if (!is_array($partido) || ($partido['status'] ?? '') !== 'scheduled') {
        return $conNombre ? $prefijoEquipo . 'sin partido publicado' : 'Sin partido publicado';
    }
    $rival = $partido['condition'] === 'local' ? $partido['away'] : $partido['home'];
    $fecha = $partido['date'] ? date('d/m', strtotime((string) $partido['date'])) : 'Fecha por confirmar';
    $hora = $partido['time'] ? ' · ' . $partido['time'] : '';
    $donde = $partido['condition'] === 'local' ? 'vs' : 'en casa de';
    return "{$prefijoEquipo}{$fecha}{$hora} {$donde} {$rival}";
}
?>
<!DOCTYPE html>
<html lang="es">
  <head>
<?php require __DIR__ . '/aplicacion/vistas/cabecera-html.php'; ?>
  </head>
  <body>
    <a class="skip-link" href="#contenido-principal">Saltar al contenido principal</a>

    <!-- Cabecera con el escudo y el menú -->
    <header class="cabecera">
      <figure class="identidad-club">
        <a href="#inicio" aria-label="Ir al inicio"><img class="escudo" src="images/club/escudo-192.png" alt="Escudo del Atlético San Juan" width="96" height="96" /></a>
        <figcaption class="texto-identidad">
          <h1 class="logotipo"><?= e(strtoupper($sitio['club']['nombre'])); ?></h1>
          <p><?= e($sitio['club']['lema']); ?></p>
        </figcaption>
      </figure>

      <button class="boton-menu" id="boton-menu" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="navegacion-principal"><span></span><span></span><span></span></button>

      <nav class="navegacion" id="navegacion-principal" aria-label="Principal">
        <a href="#inicio">Inicio</a>
        <a href="#club">Club</a>
        <div class="nav-categorias">
          <a href="#categorias" class="enlace-categorias">Categorías</a>
          <details class="nav-desplegable">
            <summary aria-label="Abrir categorías"></summary>
            <div class="menu-categorias">
              <?php foreach ($equipos as $slug => $equipo): ?>
                <a href="<?= e(ruta_equipo($slug)); ?>"><?= e($equipo['nombre']); ?></a>
              <?php endforeach; ?>
            </div>
          </details>
        </div>
        <a href="#contacto">Contacto</a>
      </nav>

    </header>

    <main id="contenido-principal">
      <!-- Portada principal -->
      <section class="portada" id="inicio">
        <section class="hero-portada">
          <header class="encabezado-portada">
            <section class="contenido-portada">
              <p class="subtitulo">Un club de barrio</p>
              <h2>ATLÉTICO <span>SAN JUAN</span></h2>
              <p class="descripcion-portada">Historia, compromiso, identidad y ganas de competir cada fin de semana con los colores verde y blanco por delante.</p>
            </section>
          </header>
          <figure class="escudo-principal"><img src="images/club/escudo-512.png" alt="Escudo principal del Atlético San Juan" width="512" height="512" /></figure>
        </section>

        <section class="resumen-portada" aria-label="Resumen del club">
            <article><strong><?= e((string) $sitio['club']['fundacion']); ?></strong><p>año de fundación</p></article>
          <article><strong><?= e((string) $anosHistoria); ?></strong><p>años de historia</p></article>
          <article><strong><?= e((string) count($equipos)); ?></strong><p>equipos federados esta temporada</p></article>
        </section>
      </section>

      <!-- Texto corto para presentar el club -->
      <section class="presentacion-club" id="club">
        <header class="encabezado-seccion"><p class="subtitulo">Información del club</p><h2>un club con identidad propia</h2></header>
        <article class="texto-club">
          <p>Desde 1973, el Atlético San Juan es mucho más que un club: es una parte de la identidad de María Jiménez. Con sede en Santa Cruz de Tenerife y una clara apuesta por la cantera, trabajamos cada día para formar jugadores, unir al barrio y vivir el fútbol con esfuerzo, humildad y sentimiento verdiblanco.</p>
          <p>Además de su equipo regional, el Atlético San Juan mantiene una fuerte apuesta por la cantera y el fútbol base, dando espacio a niños y jóvenes para crecer deportivamente en un entorno cercano, familiar y de barrio.</p>
        </article>
      </section>

      <!-- Dos reclamos del club para darles mas visibilidad -->
      <section class="reclamos-club" aria-label="Campus y escuela de porteros">
        <header class="encabezado-seccion">
          <p class="subtitulo">Proyectos destacados</p>
          <h2>dos experiencias que marcan el club</h2>
        </header>
        <div class="grid-reclamos">
          <article class="tarjeta-reclamo">
            <figure class="imagen-reclamo">
              <img src="images/club/campus.webp" loading="lazy" width="800" height="1200" alt="Imagen del campus del Atlético San Juan" />
            </figure>
            <div class="contenido-reclamo">
              <p class="etiqueta-reclamo">Campus</p>
              <h3>Campus Atlético San Juan</h3>
              <p>Una propuesta pensada para disfrutar del fútbol en periodos especiales, con tecnificación, convivencia, juegos y actividades para seguir creciendo dentro del ambiente del club.</p>
            </div>
          </article>

          <article class="tarjeta-reclamo">
            <figure class="imagen-reclamo">
              <img src="images/club/porteros.webp" loading="lazy" width="800" height="1200" alt="Imagen de la escuela de porteros del Atlético San Juan" />
            </figure>
            <div class="contenido-reclamo">
              <p class="etiqueta-reclamo">Porteros</p>
              <h3>Escuela de Porteros</h3>
              <p>Un espacio específico para trabajar técnica, reflejos, blocajes, juego aéreo y confianza, dando a los porteros una preparación más cuidada y adaptada a su posición.</p>
            </div>
          </article>
        </div>
      </section>

      <!-- Carrusel de categorias -->
      <section class="plantilla" id="categorias">
        <header class="encabezado-seccion encabezado-plantilla"><p class="subtitulo">Categorías</p><h2>Consulta rápida por categorías</h2></header>
        <section class="carrusel-jugadores" aria-label="Carrusel de categorias">
          <header class="controles-carrusel">
            <p>Competición y próximo partido de cada equipo, actualizados con la Federación</p>
            <nav class="botones-carrusel" aria-label="Controles del carrusel"><button class="boton-carrusel" id="anterior" type="button" aria-label="Categoría anterior">&#10094;</button><button class="boton-carrusel" id="siguiente" type="button" aria-label="Categoría siguiente">&#10095;</button></nav>
          </header>

          <section class="ventana-carrusel">
            <ol class="pista-carrusel" id="pista-carrusel">
              <?php foreach ($categorias['portada'] as $categoria): ?>
                <?php $equiposTarjeta = array_values(array_filter($categoria['equipos'], static fn (string $slug): bool => isset($equipos[$slug]))); ?>
                <?php if ($equiposTarjeta === []) { continue; } ?>
                <li class="diapositiva-jugador">
                  <article class="tarjeta-jugador tarjeta-categoria tarjeta-categoria--deportiva <?= e($categoria['clase_tarjeta']); ?>">
                    <header class="contenido-jugador">
                      <div class="resumen-categoria resumen-categoria--deportiva">
                        <figure class="imagen-categoria-tarjeta">
                          <img src="<?= e($categoria['imagen']); ?>" alt="" loading="lazy" width="620" height="991" />
                        </figure>
                        <div class="texto-categoria-tarjeta">
                          <p class="posicion"><?= e($categoria['etapa']); ?></p>
                          <h3><?= e($categoria['nombre']); ?></h3>
                          <p class="descripcion-jugador"><?= e($categoria['descripcion']); ?></p>
                          <div class="acciones-categoria">
                            <?php foreach ($equiposTarjeta as $slug): ?>
                              <a class="boton-equipo" href="<?= e(ruta_equipo($slug)); ?>"><?= e(count($equiposTarjeta) > 1 ? 'Equipo ' . strtoupper(substr($slug, -1)) : 'Ver equipo'); ?></a>
                            <?php endforeach; ?>
                          </div>
                        </div>
                      </div>

                      <dl class="ficha-categoria">
                        <?php foreach ($equiposTarjeta as $slug): ?>
                          <?php if (($resumenes[$slug]['competicion'] ?? '') !== ''): ?>
                            <div><dt>Competición<?= count($equiposTarjeta) > 1 ? ' ' . e($equipos[$slug]['nombre']) : ''; ?></dt><dd><?= e($resumenes[$slug]['competicion']); ?></dd></div>
                          <?php endif; ?>
                        <?php endforeach; ?>
                        <div><dt>Próximo partido</dt><dd>
                          <?php foreach ($equiposTarjeta as $indice => $slug): ?>
                            <?= $indice > 0 ? '<br />' : ''; ?><?= e(texto_proximo_partido($resumenes[$slug], $equipos[$slug]['nombre'], count($equiposTarjeta) > 1)); ?>
                          <?php endforeach; ?>
                        </dd></div>
                        <div><dt>Campo</dt><dd><?= e($sitio['club']['campo']); ?></dd></div>
                        <div><dt>Contacto</dt><dd><a href="mailto:<?= e($sitio['club']['correo']); ?>"><?= e($sitio['club']['correo']); ?></a></dd></div>
                      </dl>
                    </header>
                  </article>
                </li>
              <?php endforeach; ?>
            </ol>
          </section>
        </section>
      </section>
    </main>

<?php $claseFooter = 'pie'; require __DIR__ . '/aplicacion/vistas/pie.php'; ?>

    <script src="script.js?v=<?= e((string) @filemtime(__DIR__ . '/script.js')); ?>" defer></script>
  </body>
</html>
