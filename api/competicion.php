<?php
declare(strict_types=1);

// API JSON con la clasificación, la jornada y los partidos de un equipo.
// Uso: api/competicion.php?slug=alevin-a[&jornada=5]

ini_set('display_errors', '0');
require_once __DIR__ . '/../aplicacion/competicion.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$jornada = filter_var($_GET['jornada'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);

try {
    $datos = obtener_datos_competicion($slug, $jornada === false ? null : $jornada);
    // Los datos cambian como mucho unas pocas veces al día.
    header('Cache-Control: public, max-age=300');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
} catch (CompeticionNoDisponible $error) {
    http_response_code(404);
    header('Cache-Control: public, max-age=60');
    echo json_encode(['error' => true, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('api/competicion.php: ' . $error->getMessage());
    http_response_code(500);
    header('Cache-Control: no-store');
    echo json_encode(['error' => true, 'message' => 'No se pudieron cargar los datos de competición.'], JSON_UNESCAPED_UNICODE);
}
