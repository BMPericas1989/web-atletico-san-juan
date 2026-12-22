<?php
declare(strict_types=1);

// Prepara lo común a todas las páginas: configuración, datos del club y utilidades.

// En producción los errores van al registro del servidor, nunca a la pantalla.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/competicion.php';

$sitio = require __DIR__ . '/datos/general.php';
$categorias = require __DIR__ . '/datos/categorias.php';
$equipos = cargar_equipos($categorias);

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
}

// Escapa texto para escribirlo dentro del HTML.
function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

// Ruta de la página de un equipo, relativa a la raíz de la web.
function ruta_equipo(string $slug): string
{
    return "categorias/{$slug}/";
}

/**
 * Une los textos de cada equipo (aplicacion/datos/categorias.php) con su
 * configuración de la FTF (datos/competiciones.json). Solo se publican los
 * equipos que están en la configuración de la FTF.
 */
function cargar_equipos(array $categorias): array
{
    $equipos = [];
    foreach (leer_configuracion_competiciones()['equipos'] as $configuracion) {
        $slug = (string) $configuracion['slug'];
        $equipos[$slug] = array_merge(
            ['descripcion' => '', 'cuerpo_tecnico' => [], 'entrenos' => '', 'contacto' => ''],
            $categorias['equipos'][$slug] ?? [],
            [
                'slug' => $slug,
                'nombre' => (string) ($categorias['equipos'][$slug]['nombre'] ?? $configuracion['nombre']),
                'modo' => (string) ($configuracion['modo'] ?? 'standard'),
            ]
        );
    }

    return $equipos;
}
