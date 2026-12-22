<?php
declare(strict_types=1);

// Lectura de los datos de competición que genera herramientas/actualizar_ftf.py.
// Cada equipo tiene su base SQLite en datos/competiciones/<slug>.sqlite.

const CARPETA_DATOS = __DIR__ . '/../datos';

final class CompeticionNoDisponible extends RuntimeException
{
}

function leer_configuracion_competiciones(): array
{
    static $configuracion = null;
    if ($configuracion === null) {
        $texto = @file_get_contents(CARPETA_DATOS . '/competiciones.json');
        $configuracion = $texto === false ? null : json_decode($texto, true);
        if (!is_array($configuracion) || !is_array($configuracion['equipos'] ?? null)) {
            error_log('competiciones.json no existe o no es válido');
            $configuracion = ['equipos' => []];
        }
    }

    return $configuracion;
}

function ruta_base_competicion(string $slug): string
{
    if (preg_match('/^[a-z0-9-]{1,40}$/', $slug) !== 1) {
        throw new CompeticionNoDisponible('Categoría desconocida.');
    }

    foreach (leer_configuracion_competiciones()['equipos'] as $equipo) {
        if (($equipo['slug'] ?? '') === $slug) {
            $ruta = CARPETA_DATOS . "/competiciones/{$slug}.sqlite";
            if (!is_file($ruta)) {
                throw new CompeticionNoDisponible('Todavía no hay datos de competición para este equipo.');
            }
            return $ruta;
        }
    }

    throw new CompeticionNoDisponible('Categoría desconocida.');
}

function abrir_base_competicion(string $ruta): PDO
{
    $conexion = new PDO('sqlite:' . $ruta, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
    ]);

    return $conexion;
}

function leer_meta_competicion(PDO $conexion): array
{
    $meta = [];
    foreach ($conexion->query('SELECT clave, valor FROM meta') as $fila) {
        $meta[(string) $fila['clave']] = (string) $fila['valor'];
    }

    return $meta;
}

/**
 * Todo lo que necesita la página de un equipo para una jornada concreta
 * (por defecto, la última jornada con resultados).
 */
function obtener_datos_competicion(string $slug, ?int $jornadaSolicitada = null): array
{
    $conexion = abrir_base_competicion(ruta_base_competicion($slug));
    $meta = leer_meta_competicion($conexion);

    $jornadas = $conexion->query(
        'SELECT MIN(jornada) AS minima, MAX(jornada) AS maxima,
                MAX(CASE WHEN goles_local IS NOT NULL AND goles_visitante IS NOT NULL THEN jornada END) AS jugada
         FROM partidos'
    )->fetch();
    $minima = (int) ($jornadas['minima'] ?? 0);
    $maxima = (int) ($jornadas['maxima'] ?? 0);
    if ($minima <= 0 || $maxima <= 0) {
        throw new CompeticionNoDisponible('Todavía no hay partidos publicados para este equipo.');
    }

    $jornadaPorDefecto = (int) ($jornadas['jugada'] ?? 0) ?: $minima;
    $jornada = max($minima, min($maxima, $jornadaSolicitada ?? $jornadaPorDefecto));

    // Los equipos retirados de la competición no cuentan en la clasificación (columna opcional).
    $equiposGrupo = array_values(array_filter(
        $conexion->query('SELECT * FROM equipos')->fetchAll(),
        static fn (array $fila): bool => empty($fila['retirado'])
    ));
    $codigoPropio = (int) ($meta['equipo_codigo'] ?? 0);
    $equipoPropio = null;
    foreach ($equiposGrupo as $fila) {
        if ((int) $fila['codigo_ftf'] === $codigoPropio) {
            $equipoPropio = $fila;
        }
    }
    if ($equipoPropio === null) {
        throw new RuntimeException("La base de {$slug} no contiene al equipo del club.");
    }
    $idPropio = (int) $equipoPropio['id'];

    // En la última jornada jugada se muestra la clasificación oficial de la FTF, que
    // tiene en cuenta equipos retirados, sanciones y su criterio de orden. Para
    // jornadas anteriores (o si no se pudo descargar) se calcula con los resultados.
    $oficial = $jornada === $jornadaPorDefecto ? leer_clasificacion_oficial($conexion) : [];
    if (!isset($oficial[$idPropio])) {
        $oficial = [];
    }
    if ($oficial !== []) {
        $clasificacion = $oficial;
        $anterior = array_map(static fn (array $fila): array => ['position' => $fila['previousPosition']], $oficial);
    } else {
        $clasificacion = calcular_clasificacion($conexion, $equiposGrupo, $jornada);
        $anterior = $jornada > $minima ? calcular_clasificacion($conexion, $equiposGrupo, $jornada - 1) : [];
    }

    $filas = [];
    $resumen = null;
    foreach ($clasificacion as $id => $fila) {
        $previa = $anterior[$id]['position'] ?? null;
        $fila['movement'] = $oficial !== [] && $previa === null
            ? null
            : calcular_movimiento($fila['position'], $previa);
        unset($fila['previousPosition']);
        $fila['form'] = obtener_racha($conexion, $id, $jornada);
        $fila['isCurrentTeam'] = $id === $idPropio;
        unset($fila['id']);
        $filas[] = $fila;
        if ($id === $idPropio) {
            $resumen = $fila;
        }
    }

    return [
        'meta' => [
            'slug' => $slug,
            'team' => (string) $equipoPropio['nombre_mostrar'],
            'competition' => (string) ($meta['competicion'] ?? ''),
            'season' => (string) ($meta['temporada'] ?? ''),
            'mode' => (string) ($meta['modo'] ?? 'standard'),
            'updatedAt' => (string) ($meta['actualizado'] ?? ''),
            'jornadaActual' => $jornada,
            'minJornada' => $minima,
            'maxJornada' => $maxima,
        ],
        'summary' => $resumen,
        'lastMatch' => obtener_ultimo_partido($conexion, $idPropio),
        'nextMatch' => obtener_siguiente_partido($conexion, $idPropio),
        'currentRound' => obtener_resultados_jornada($conexion, $jornada, $idPropio),
        'classification' => $filas,
    ];
}

/**
 * Resumen corto para la portada: competición y próximo partido. Nunca lanza
 * excepciones: si no hay datos devuelve null y la portada lo omite.
 */
function obtener_resumen_portada(string $slug): ?array
{
    try {
        $conexion = abrir_base_competicion(ruta_base_competicion($slug));
        $meta = leer_meta_competicion($conexion);
        $propio = $conexion->prepare('SELECT id FROM equipos WHERE codigo_ftf = ?');
        $propio->execute([(int) ($meta['equipo_codigo'] ?? 0)]);
        $id = $propio->fetchColumn();
        if ($id === false) {
            return null;
        }

        return [
            'competicion' => (string) ($meta['competicion'] ?? ''),
            'siguiente' => obtener_siguiente_partido($conexion, (int) $id),
        ];
    } catch (Throwable $error) {
        if (!$error instanceof CompeticionNoDisponible) {
            error_log("Resumen de portada de {$slug}: " . $error->getMessage());
        }
        return null;
    }
}

function calcular_clasificacion(PDO $conexion, array $equiposGrupo, int $jornada): array
{
    $tabla = [];
    foreach ($equiposGrupo as $equipo) {
        $tabla[(int) $equipo['id']] = [
            'id' => (int) $equipo['id'],
            'team' => (string) $equipo['nombre_mostrar'],
            'crest' => (string) $equipo['escudo'],
            'points' => 0, 'played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0,
            'goalsFor' => 0, 'goalsAgainst' => 0, 'goalDifference' => 0,
        ];
    }

    $consulta = $conexion->prepare(
        'SELECT local_id, visitante_id, goles_local, goles_visitante FROM partidos
         WHERE jornada <= :jornada AND goles_local IS NOT NULL AND goles_visitante IS NOT NULL'
    );
    $consulta->execute(['jornada' => $jornada]);

    foreach ($consulta->fetchAll() as $partido) {
        $local = (int) $partido['local_id'];
        $visitante = (int) $partido['visitante_id'];
        if (!isset($tabla[$local], $tabla[$visitante])) {
            continue; // partido contra un equipo retirado: no cuenta
        }
        $golesLocal = (int) $partido['goles_local'];
        $golesVisitante = (int) $partido['goles_visitante'];

        foreach ([[$local, $golesLocal, $golesVisitante], [$visitante, $golesVisitante, $golesLocal]] as [$id, $favor, $contra]) {
            $tabla[$id]['played']++;
            $tabla[$id]['goalsFor'] += $favor;
            $tabla[$id]['goalsAgainst'] += $contra;
            if ($favor > $contra) {
                $tabla[$id]['won']++;
                $tabla[$id]['points'] += 3;
            } elseif ($favor === $contra) {
                $tabla[$id]['drawn']++;
                $tabla[$id]['points']++;
            } else {
                $tabla[$id]['lost']++;
            }
        }
    }

    foreach ($tabla as &$fila) {
        $fila['goalDifference'] = $fila['goalsFor'] - $fila['goalsAgainst'];
    }
    unset($fila);

    uasort($tabla, static fn (array $a, array $b): int =>
        [$b['points'], $b['goalDifference'], $b['goalsFor'], $a['team']]
        <=> [$a['points'], $a['goalDifference'], $a['goalsFor'], $b['team']]);

    $posicion = 0;
    foreach ($tabla as &$fila) {
        $fila['position'] = ++$posicion;
    }
    unset($fila);

    return $tabla;
}

/**
 * Clasificación oficial guardada por el actualizador, indexada por id de equipo.
 * Devuelve [] si la base es antigua (sin la tabla) o no la tiene.
 */
function leer_clasificacion_oficial(PDO $conexion): array
{
    $existe = $conexion->query(
        "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'clasificacion_oficial'"
    )->fetchColumn();
    if ($existe === false) {
        return [];
    }

    $tabla = [];
    $consulta = $conexion->query(
        'SELECT c.*, e.nombre_mostrar, e.escudo FROM clasificacion_oficial c
         INNER JOIN equipos e ON e.id = c.equipo_id ORDER BY c.posicion'
    );
    foreach ($consulta->fetchAll() as $fila) {
        $id = (int) $fila['equipo_id'];
        $tabla[$id] = [
            'id' => $id,
            'team' => (string) $fila['nombre_mostrar'],
            'crest' => (string) $fila['escudo'],
            'points' => (int) $fila['puntos'],
            'played' => (int) $fila['jugados'],
            'won' => (int) $fila['ganados'],
            'drawn' => (int) $fila['empatados'],
            'lost' => (int) $fila['perdidos'],
            'goalsFor' => (int) $fila['goles_favor'],
            'goalsAgainst' => (int) $fila['goles_contra'],
            'goalDifference' => (int) $fila['goles_favor'] - (int) $fila['goles_contra'],
            'position' => (int) $fila['posicion'],
            'previousPosition' => $fila['posicion_anterior'] === null ? null : (int) $fila['posicion_anterior'],
        ];
    }

    return $tabla;
}

function calcular_movimiento(int $actual, ?int $anterior): array
{
    if ($anterior === null || $anterior === $actual) {
        return ['icon' => 'flechaderecha.png', 'label' => 'Se mantiene', 'delta' => '-'];
    }

    return $actual < $anterior
        ? ['icon' => 'flechaarriba.png', 'label' => 'Sube', 'delta' => (string) ($anterior - $actual)]
        : ['icon' => 'flechabajo.png', 'label' => 'Baja', 'delta' => (string) ($actual - $anterior)];
}

function crear_resultado(int $propios, int $rivales): array
{
    if ($propios > $rivales) {
        return ['code' => 'ganados', 'icon' => 'ganados.png', 'label' => 'Victoria'];
    }
    if ($propios < $rivales) {
        return ['code' => 'perdidos', 'icon' => 'perdidos.png', 'label' => 'Derrota'];
    }

    return ['code' => 'empatados', 'icon' => 'empatados.png', 'label' => 'Empate'];
}

function obtener_racha(PDO $conexion, int $equipo, int $jornada): array
{
    $consulta = $conexion->prepare(
        'SELECT local_id, goles_local, goles_visitante FROM partidos
         WHERE jornada <= :jornada AND goles_local IS NOT NULL AND goles_visitante IS NOT NULL
           AND (local_id = :equipo OR visitante_id = :equipo)
         ORDER BY jornada DESC, fecha_partido DESC, id DESC LIMIT 5'
    );
    $consulta->execute(['jornada' => $jornada, 'equipo' => $equipo]);

    $racha = [];
    foreach (array_reverse($consulta->fetchAll()) as $partido) {
        $esLocal = (int) $partido['local_id'] === $equipo;
        $racha[] = crear_resultado(
            (int) ($esLocal ? $partido['goles_local'] : $partido['goles_visitante']),
            (int) ($esLocal ? $partido['goles_visitante'] : $partido['goles_local'])
        );
    }

    return $racha;
}

const CONSULTA_PARTIDOS = 'SELECT p.jornada, p.fecha_jornada, p.fecha_partido, p.hora, p.campo, p.local_id, p.visitante_id,
        p.goles_local, p.goles_visitante, el.nombre_mostrar AS local_nombre, ev.nombre_mostrar AS visitante_nombre
    FROM partidos p
    INNER JOIN equipos el ON el.id = p.local_id
    INNER JOIN equipos ev ON ev.id = p.visitante_id';

function obtener_ultimo_partido(PDO $conexion, int $equipo): array
{
    $consulta = $conexion->prepare(CONSULTA_PARTIDOS . '
        WHERE p.goles_local IS NOT NULL AND p.goles_visitante IS NOT NULL
          AND (p.local_id = :equipo OR p.visitante_id = :equipo)
        ORDER BY p.jornada DESC, p.fecha_partido DESC, p.id DESC LIMIT 1');
    $consulta->execute(['equipo' => $equipo]);
    $partido = $consulta->fetch();

    if (!is_array($partido)) {
        return ['result' => ['code' => 'pending', 'icon' => '', 'label' => 'Pendiente'],
                'message' => 'El equipo todavía no ha jugado ningún partido en esta competición.'];
    }

    $esLocal = (int) $partido['local_id'] === $equipo;

    return [
        'jornada' => (int) $partido['jornada'],
        'date' => $partido['fecha_partido'],
        'time' => $partido['hora'],
        'venue' => $partido['campo'],
        'home' => $partido['local_nombre'],
        'away' => $partido['visitante_nombre'],
        'homeGoals' => (int) $partido['goles_local'],
        'awayGoals' => (int) $partido['goles_visitante'],
        'result' => crear_resultado(
            (int) ($esLocal ? $partido['goles_local'] : $partido['goles_visitante']),
            (int) ($esLocal ? $partido['goles_visitante'] : $partido['goles_local'])
        ),
        'message' => null,
    ];
}

/** Primer partido sin resultado a partir de hoy (o el primero sin resultado si no tiene fecha). */
function obtener_siguiente_partido(PDO $conexion, int $equipo): array
{
    $consulta = $conexion->prepare(CONSULTA_PARTIDOS . '
        WHERE (p.goles_local IS NULL OR p.goles_visitante IS NULL)
          AND (p.local_id = :equipo OR p.visitante_id = :equipo)
          AND (p.fecha_partido IS NULL OR p.fecha_partido >= :hoy)
        ORDER BY p.jornada ASC, p.fecha_partido ASC, p.id ASC LIMIT 1');
    $consulta->execute(['equipo' => $equipo, 'hoy' => date('Y-m-d')]);
    $partido = $consulta->fetch();

    if (!is_array($partido)) {
        return ['status' => 'pending', 'message' => 'No hay más partidos publicados por la Federación en esta fase.'];
    }

    return [
        'status' => 'scheduled',
        'jornada' => (int) $partido['jornada'],
        'date' => $partido['fecha_partido'],
        'time' => $partido['hora'],
        'venue' => $partido['campo'],
        'home' => $partido['local_nombre'],
        'away' => $partido['visitante_nombre'],
        'condition' => (int) $partido['local_id'] === $equipo ? 'local' : 'visitante',
        'message' => null,
    ];
}

function obtener_resultados_jornada(PDO $conexion, int $jornada, int $equipo): array
{
    $consulta = $conexion->prepare(CONSULTA_PARTIDOS . '
        WHERE p.jornada = :jornada ORDER BY p.fecha_partido ASC, p.hora ASC, p.id ASC');
    $consulta->execute(['jornada' => $jornada]);

    $hoy = date('Y-m-d');
    $partidos = [];
    $fechaOficial = null;
    foreach ($consulta->fetchAll() as $partido) {
        $fechaOficial ??= $partido['fecha_jornada'];
        $jugado = $partido['goles_local'] !== null && $partido['goles_visitante'] !== null;
        $partidos[] = [
            'date' => $partido['fecha_partido'],
            'time' => $partido['hora'],
            'venue' => $partido['campo'],
            'home' => $partido['local_nombre'],
            'away' => $partido['visitante_nombre'],
            'homeGoals' => $jugado ? (int) $partido['goles_local'] : null,
            'awayGoals' => $jugado ? (int) $partido['goles_visitante'] : null,
            'played' => $jugado,
            'isToday' => $partido['fecha_partido'] === $hoy,
            'involvesCurrentTeam' => (int) $partido['local_id'] === $equipo || (int) $partido['visitante_id'] === $equipo,
        ];
    }

    return [
        'number' => $jornada,
        'label' => 'Jornada ' . $jornada,
        'officialDate' => $fechaOficial,
        'matches' => $partidos,
    ];
}
