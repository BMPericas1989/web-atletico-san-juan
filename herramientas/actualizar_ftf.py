#!/usr/bin/env python3
"""Actualiza los datos de competición de todos los equipos del club desde ftf.es.

Para cada equipo de datos/competiciones.json:
  1. Busca en la FTF la competición y el grupo en los que juega esta temporada
     (si hay varias fases, elige la más reciente que ya haya empezado).
  2. Descarga el calendario y la tabla cruzada del grupo.
  3. Genera datos/competiciones/<slug>.sqlite.

Solo usa la librería estándar de Python (no hace falta navegador ni cookies).
Si algo falla con un equipo, se conserva su base de datos anterior y se sigue
con los demás. El resultado de cada ejecución queda en
datos/estado-actualizacion.json.

Uso:
    python herramientas/actualizar_ftf.py              # todos los equipos
    python herramientas/actualizar_ftf.py alevin-a     # solo algunos
    python herramientas/actualizar_ftf.py --fuentes DIR  # leer HTML guardados (pruebas)
"""

from __future__ import annotations

import argparse
import datetime as dt
import html
import http.cookiejar
import json
import os
import re
import sqlite3
import sys
import tempfile
import time
import unicodedata
import urllib.error
import urllib.request
from dataclasses import dataclass, field
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
CONFIGURACION = RAIZ / "datos" / "competiciones.json"
ESCUDOS_MANUALES = RAIZ / "datos" / "escudos.json"
CARPETA_BASES = RAIZ / "datos" / "competiciones"
ESTADO = RAIZ / "datos" / "estado-actualizacion.json"
CARPETA_ESCUDOS = RAIZ / "images" / "futboltenerife" / "escudos"
ESCUDO_GENERICO = "images/futboltenerife/escudos/escudo-generico.png"

FTF = "https://www.ftf.es/pnfg/NPcd/"
URL_CALENTAR_SESION = FTF + "NFG_LstEquipos?cod_primaria=1000119"
URL_COMPETICIONES_EQUIPO = FTF + "NFG_VisCompeticiones_Equipo?cod_primaria=1000123&codequipo={equipo}&codtemporada={temporada}"
URL_CALENDARIO = FTF + "NFG_VisCalendario_Vis?cod_primaria=1000120&codgrupo={grupo}&codcompeticion={competicion}&codtemporada={temporada}&CodJornada=1&CDetalle=1"
URL_TABLA_CRUZADA = FTF + "NFG_VisTablaCruzada?cod_primaria=1000120&CodGrupo={grupo}"
URL_CLASIFICACION = FTF + "NFG_VisClasificacion?cod_primaria=1000120&codgrupo={grupo}&codcompeticion={competicion}"

AGENTE = "Mozilla/5.0 (compatible; web-atletico-san-juan/1.0; actualizador de resultados)"
PAUSA_ENTRE_PETICIONES = 8.0  # segundos entre peticiones: la FTF corta (respuestas vacías) si se le pide muy seguido


# --------------------------------------------------------------------------- #
# Utilidades
# --------------------------------------------------------------------------- #

def limpiar(texto: str) -> str:
    texto = re.sub(r"<[^>]+>", " ", texto)
    texto = html.unescape(texto).replace("\xa0", " ").replace('"', "")
    return re.sub(r"\s+", " ", texto).strip()


def clave_nombre(texto: str) -> str:
    """Normaliza un nombre de equipo para poder compararlo entre páginas."""
    texto = unicodedata.normalize("NFKD", limpiar(texto)).encode("ascii", "ignore").decode()
    return re.sub(r"[^A-Z0-9]", "", texto.upper())


PALABRAS_MINUSCULA = {"DE", "DEL", "LA", "LAS", "LOS", "EL", "Y"}


def nombre_bonito(oficial: str) -> str:
    """'C.D. AFB. TEGUESTE C' -> 'C.D. Afb. Tegueste C'."""
    partes = []
    for indice, palabra in enumerate(oficial.split()):
        if re.fullmatch(r"(?:[A-ZÑ]{1,2}\.){2,}", palabra) or re.fullmatch(r"[A-ZÑ]", palabra) or "/" in palabra:
            partes.append(palabra)
        elif indice > 0 and palabra in PALABRAS_MINUSCULA:
            partes.append(palabra.lower())
        else:
            partes.append(palabra[:1] + palabra[1:].lower())
    return " ".join(partes)


def temporada_actual(hoy: dt.date) -> tuple[int, str]:
    """La temporada empieza en julio. La FTF numera 2025-26 como 21, 2026-27 como 22..."""
    inicio = hoy.year if hoy.month >= 7 else hoy.year - 1
    return inicio - 2004, f"{inicio}-{inicio + 1}"


def fecha_iso(texto: str | None) -> str | None:
    if not texto:
        return None
    coincidencia = re.fullmatch(r"(\d{2})-(\d{2})-(\d{4})", texto.strip())
    if not coincidencia:
        return None
    dia, mes, ano = coincidencia.groups()
    return f"{ano}-{mes}-{dia}"


# --------------------------------------------------------------------------- #
# Descarga
# --------------------------------------------------------------------------- #

class ClienteFTF:
    """Cliente HTTP con sesión. La FTF da una sesión anónima con una cookie; sin
    ella redirige a NLogin. Por eso primero se visita una página cualquiera."""

    def __init__(self) -> None:
        self.cookies = http.cookiejar.CookieJar()
        self.abridor = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies))
        self.abridor.addheaders = [
            ("User-Agent", AGENTE),
            ("Accept-Language", "es-ES,es;q=0.9"),
        ]
        self.ultima_peticion = 0.0
        self.sesion_iniciada = False

    def _pedir(self, url: str) -> tuple[str, str]:
        espera = PAUSA_ENTRE_PETICIONES - (time.monotonic() - self.ultima_peticion)
        if espera > 0:
            time.sleep(espera)
        self.ultima_peticion = time.monotonic()
        with self.abridor.open(url, timeout=60) as respuesta:
            cuerpo = respuesta.read()
            juego = respuesta.headers.get_content_charset() or "iso-8859-15"
            return respuesta.geturl(), cuerpo.decode(juego, errors="replace")

    def obtener(self, url: str) -> str:
        if not self.sesion_iniciada:
            self._pedir(URL_CALENTAR_SESION)
            self.sesion_iniciada = True

        ultimo_error: Exception | None = None
        for intento in range(4):
            try:
                url_final, texto = self._pedir(url)
                if "NLogin" in url_final:
                    # Sesión caducada: pedimos una nueva y reintentamos.
                    self._pedir(URL_CALENTAR_SESION)
                    raise RuntimeError("la FTF pidió una sesión nueva")
                if len(texto) < 2000:
                    # Respuesta vacía: la FTF está limitando peticiones. Esperamos cada vez más.
                    raise RuntimeError("la FTF devolvió una página vacía (demasiadas peticiones seguidas)")
                return texto
            except (urllib.error.URLError, TimeoutError, RuntimeError) as error:
                ultimo_error = error
                if intento < 3:
                    time.sleep(60 * 2 ** intento)  # 1, 2 y 4 minutos
        raise RuntimeError(f"no se pudo descargar {url}: {ultimo_error}")


class FuentesGuardadas:
    """Lee páginas guardadas en disco en lugar de pedirlas (para pruebas)."""

    def __init__(self, carpeta: Path) -> None:
        self.carpeta = carpeta

    def obtener(self, url: str) -> str:
        nombre = re.sub(r"[^A-Za-z0-9]+", "_", url.split("/NPcd/")[-1])[:180] + ".html"
        ruta = self.carpeta / nombre
        if not ruta.is_file():
            raise RuntimeError(f"no existe la fuente guardada {ruta}")
        return ruta.read_text(encoding="utf-8", errors="replace")


# --------------------------------------------------------------------------- #
# Lectura de las páginas de la FTF
# --------------------------------------------------------------------------- #

@dataclass
class Fase:
    competicion: str
    codcompeticion: int
    grupo: str
    codgrupo: int


@dataclass
class Partido:
    jornada: int
    fecha_jornada: str
    local: str
    visitante: str
    campo: str | None
    fecha: str | None
    hora: str | None


@dataclass
class Calendario:
    titulo: str
    partidos: list[Partido] = field(default_factory=list)


def leer_fases_temporada(pagina: str, etiqueta_temporada: str) -> list[Fase]:
    """Competiciones del equipo en la temporada, en el orden de la FTF (de la primera fase a la última)."""
    inicio = pagina.find(etiqueta_temporada)
    if inicio < 0:
        return []
    siguiente = re.search(r"<h4[^>]*>(?:&nbsp;|\s)*\d{4}-\d{4}", pagina[inicio + len(etiqueta_temporada):])
    fin = inicio + len(etiqueta_temporada) + siguiente.start() if siguiente else len(pagina)
    bloque = pagina[inicio:fin]

    fases = []
    for fila in re.findall(r"<tr>(.*?)</tr>", bloque, re.S):
        competicion = re.search(r"codcompeticion=(\d+)['\"]?>(.*?)</a>", fila, re.S)
        grupo = re.search(r"codgrupo=(\d+)['\"]?>(.*?)</a>", fila, re.S)
        if competicion and grupo:
            fases.append(Fase(limpiar(competicion.group(2)), int(competicion.group(1)),
                              limpiar(grupo.group(2)), int(grupo.group(1))))
    return fases


def es_liga(fase: Fase) -> bool:
    return not re.search(r"\b(COPA|TORNEO|AMISTOSO)\b", fase.competicion.upper())


def leer_calendario(pagina: str) -> Calendario:
    titulo = re.search(r'<h4 class="?la_roja_regular_titulo1"?>(.*?)</h4>', pagina, re.S)
    texto_titulo = limpiar(titulo.group(1)) if titulo else ""
    calendario = Calendario(re.split(r"\s+Temporada\b", texto_titulo)[0].strip(" ,"))

    cabeceras = list(re.finditer(
        r'<h5 class="?card-title"?\s*>\s*Jornada\s+(\d+)\s*<span id="?fecha_jornada_org_\d+"?\s*>\s*\(([^)]*)\)\s*(?:</span>)?', pagina))
    for indice, cabecera in enumerate(cabeceras):
        fin = cabeceras[indice + 1].start() if indice + 1 < len(cabeceras) else len(pagina)
        bloque = pagina[cabecera.end():fin]
        jornada = int(cabecera.group(1))
        fecha_jornada = cabecera.group(2).strip()

        for fila in re.split(r'<div class="?row"? style="?border-top', bloque)[1:]:
            celdas = re.findall(r'<td width="?45%"?[^>]*>(.*?)</td>', fila, re.S)
            if len(celdas) != 2:
                continue
            local, visitante = limpiar(celdas[0]), limpiar(celdas[1])
            if not local or not visitante or "DESCANSA" in (local + visitante).upper():
                continue
            campo = re.search(r'fa-map-marker[^>]*>\s*</i>(.*?)<br', fila, re.S)
            momento = re.search(r'fa-clock[^>]*>\s*</i>(.*?)</div>', fila, re.S)
            fecha = hora = None
            if momento:
                partes = limpiar(momento.group(1)).split(" - ", 1)
                fecha = fecha_iso(partes[0])
                hora = partes[1].strip() if len(partes) > 1 and partes[1].strip() else None
            calendario.partidos.append(Partido(
                jornada, fecha_jornada, local, visitante,
                (limpiar(campo.group(1)) or None) if campo else None, fecha, hora))
    return calendario


def leer_tabla_cruzada(pagina: str) -> tuple[dict[int, str], dict[tuple[int, int, int], tuple[int, int]], set[int]]:
    """Equipos del grupo, resultados y equipos retirados de la competición."""
    equipos = {}
    retirados = set()
    # Entre el nombre y el cierre de la celda puede haber un icono (p. ej. "Equipo retirado de la competición").
    for nombre, extra, codigo in re.findall(
            r"<b>([^<]+)</b>((?:(?!</td>).){0,600}?)</td>\s*<script>\s*Detalle_Equipo\((\d+)\)", pagina, re.S):
        equipos[int(codigo)] = limpiar(nombre)
        if re.search(r"retirad", extra, re.I):
            retirados.add(int(codigo))

    resultados = {}
    for local, visitante, marcador, jornada in re.findall(
            r'result\[i\]\[0\]="(-?\d+)";result\[i\]\[1\]="(-?\d+)";result\[i\]\[2\]="(.*?)";.*?result\[i\]\[3\]="(\d+)"',
            pagina):
        goles = re.fullmatch(r"(\d+)\s*-\s*(\d+)", limpiar(marcador))
        if goles and int(local) > 0 and int(visitante) > 0:
            resultados[(int(jornada), int(local), int(visitante))] = (int(goles.group(1)), int(goles.group(2)))
    return equipos, resultados, retirados


@dataclass
class FilaClasificacion:
    posicion: int
    codigo: int
    puntos: int
    jugados: int
    ganados: int
    empatados: int
    perdidos: int
    goles_favor: int
    goles_contra: int
    sancion: int


def leer_clasificacion_oficial(pagina: str) -> list[FilaClasificacion]:
    """Clasificación tal como la publica la FTF.

    Se usa la oficial porque la FTF aplica criterios que no se deducen de los
    resultados: partidos contra equipos retirados, sanciones y orden por puntos
    por partido. Los equipos retirados van en una tabla aparte y no se leen.
    """
    corte = re.search(r"retirados de la Competici", pagina, re.I)
    if corte:
        pagina = pagina[:corte.start()]

    filas = []
    for posicion, codigo, resto in re.findall(
            r'<td[^>]*>\s*(\d+)\s*</td>\s*<td[^>]*>\s*<a href="?NFG_VisCompeticiones_Grupo\?'
            r'cod_primaria=1000123&(?:amp;)?codequipo=(\d+)[^>]*>.*?</a>(.*?)</tr>', pagina, re.S):
        if any(fila.codigo == int(codigo) for fila in filas):
            break  # la página repite los equipos en una tabla resumida
        celdas = [limpiar(c) for c in re.findall(r"<td[^>]*>([^<]*)</td>", resto)]
        # Pts/PJ, Pts, casa (J G E P), fuera (J G E P), goles (F C) y, al final, sanción.
        numeros = [c for c in celdas if re.fullmatch(r"-?\d+(?:,\d+)?", c)]
        if len(numeros) < 12:
            raise RuntimeError(f"fila de clasificación incompleta (equipo {codigo})")
        valores = [int(v) for v in numeros[1:12]]
        sancion = int(numeros[12]) if len(numeros) > 12 and "," not in numeros[12] else 0
        puntos, jc, gc_, ec, pc, jf, gf_, ef, pf, favor, contra = valores
        filas.append(FilaClasificacion(int(posicion), int(codigo), puntos, jc + jf, gc_ + gf_, ec + ef, pc + pf,
                                       favor, contra, sancion))
    return filas


# --------------------------------------------------------------------------- #
# Escudos
# --------------------------------------------------------------------------- #

PREFIJOS_CLUB = r"^(?:(?:[A-Z]{1,4}\.){1,3}|AT\.|ATL\.|CD|UD|SD|AD|CF|FC|RCD)\s+"


def club_sin_letra(oficial: str) -> str:
    return re.sub(r"\s+[A-Z]$", "", oficial.strip())


class Escudos:
    def __init__(self) -> None:
        self.manuales = {}
        if ESCUDOS_MANUALES.is_file():
            datos = json.loads(ESCUDOS_MANUALES.read_text(encoding="utf-8"))
            self.manuales = {clave_nombre(k): v for k, v in datos.items() if not k.startswith("_")}
        self.archivos = {}
        if CARPETA_ESCUDOS.is_dir():
            for archivo in CARPETA_ESCUDOS.glob("1*.png"):
                self.archivos[archivo.stem[1:].lower()] = archivo.name

    def ruta(self, oficial: str) -> str:
        club = club_sin_letra(oficial)
        manual = self.manuales.get(clave_nombre(club))
        if manual:
            return manual if "/" in manual else f"images/futboltenerife/escudos/{manual}"

        # Adivinamos solo si el nombre del club (sin "C.D.", "U.D."...) coincide
        # exactamente con un archivo: así nunca se pone el escudo de otro club.
        nombre = re.sub(r"\s+(?:C\.F\.|F\.C\.)$", "", re.sub(PREFIJOS_CLUB, "", club))
        nombre = unicodedata.normalize("NFKD", nombre).encode("ascii", "ignore").decode().lower()
        candidato = self.archivos.get(re.sub(r"[^a-z0-9]", "", nombre))
        return f"images/futboltenerife/escudos/{candidato}" if candidato else ESCUDO_GENERICO


# --------------------------------------------------------------------------- #
# Proceso por equipo
# --------------------------------------------------------------------------- #

def elegir_fase(cliente, fases: list[Fase], codigo_temporada: int, hoy: dt.date) -> tuple[Fase, Calendario, str]:
    """De todas las ligas del equipo, elige la fase más reciente que ya haya empezado."""
    ligas = [fase for fase in fases if es_liga(fase)] or fases
    if not ligas:
        raise RuntimeError("el equipo no tiene competiciones esta temporada en la FTF")

    elegida = None
    for fase in reversed(ligas):
        pagina = cliente.obtener(URL_CALENDARIO.format(grupo=fase.codgrupo, competicion=fase.codcompeticion,
                                                       temporada=codigo_temporada))
        calendario = leer_calendario(pagina)
        if not calendario.partidos:
            continue
        fechas = [p.fecha for p in calendario.partidos if p.fecha]
        if fechas and min(fechas) <= hoy.isoformat():
            return fase, calendario, pagina
        elegida = (fase, calendario, pagina)  # la más antigua con calendario, por si ninguna ha empezado
    if elegida is None:
        raise RuntimeError("la FTF no tiene calendario publicado para este equipo")
    return elegida


def crear_base(destino: Path, equipo: dict, fase: Fase, calendario: Calendario,
               equipos_ftf: dict[int, str], resultados: dict, retirados: set[int], escudos: Escudos,
               temporada: str, clasificacion: list[FilaClasificacion] | None = None) -> dict:
    codigo_propio = int(equipo["codigo_equipo"])
    if codigo_propio not in equipos_ftf:
        raise RuntimeError(f"el equipo {codigo_propio} no aparece en la tabla cruzada del grupo")

    por_nombre = {clave_nombre(nombre): codigo for codigo, nombre in equipos_ftf.items()}
    filas = []
    for partido in calendario.partidos:
        local = por_nombre.get(clave_nombre(partido.local))
        visitante = por_nombre.get(clave_nombre(partido.visitante))
        if local is None or visitante is None:
            raise RuntimeError(f"no se reconoce el partido {partido.local} - {partido.visitante}")
        goles = resultados.get((partido.jornada, local, visitante))
        filas.append((partido.jornada, partido.fecha_jornada, partido.fecha, partido.hora, partido.campo,
                      local, visitante, goles[0] if goles else None, goles[1] if goles else None))

    if not filas:
        raise RuntimeError("el calendario no tiene partidos")

    clasificacion = clasificacion or []
    if any(fila.codigo not in equipos_ftf for fila in clasificacion):
        print(f"AVISO {equipo['slug']}: la clasificación oficial no cuadra con la tabla cruzada; "
              "se calculará a partir de los resultados", file=sys.stderr)
        clasificacion = []
    anteriores = posiciones_anteriores(destino, clasificacion)

    # Se escribe en un archivo temporal y se cambia de golpe: la web nunca lee una base a medias.
    descriptor, temporal = tempfile.mkstemp(suffix=".sqlite", dir=destino.parent)
    os.close(descriptor)
    try:
        conexion = sqlite3.connect(temporal)
        conexion.executescript(
            """
            CREATE TABLE meta (clave TEXT PRIMARY KEY, valor TEXT NOT NULL);
            CREATE TABLE equipos (
                id INTEGER PRIMARY KEY,
                codigo_ftf INTEGER NOT NULL UNIQUE,
                nombre_oficial TEXT NOT NULL,
                nombre_mostrar TEXT NOT NULL,
                escudo TEXT NOT NULL,
                retirado INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE partidos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                jornada INTEGER NOT NULL,
                fecha_jornada TEXT NOT NULL,
                fecha_partido TEXT,
                hora TEXT,
                campo TEXT,
                local_id INTEGER NOT NULL REFERENCES equipos(id),
                visitante_id INTEGER NOT NULL REFERENCES equipos(id),
                goles_local INTEGER,
                goles_visitante INTEGER
            );
            CREATE INDEX partidos_jornada ON partidos(jornada);
            CREATE TABLE clasificacion_oficial (
                posicion INTEGER NOT NULL,
                equipo_id INTEGER NOT NULL REFERENCES equipos(id),
                puntos INTEGER NOT NULL,
                jugados INTEGER NOT NULL,
                ganados INTEGER NOT NULL,
                empatados INTEGER NOT NULL,
                perdidos INTEGER NOT NULL,
                goles_favor INTEGER NOT NULL,
                goles_contra INTEGER NOT NULL,
                sancion INTEGER NOT NULL DEFAULT 0,
                posicion_anterior INTEGER
            );
            """
        )
        conexion.executemany(
            "INSERT INTO equipos (id, codigo_ftf, nombre_oficial, nombre_mostrar, escudo, retirado) VALUES (?, ?, ?, ?, ?, ?)",
            [(codigo, codigo, nombre, nombre_bonito(nombre),
              "images/club/escudo.png" if codigo == codigo_propio else escudos.ruta(nombre),
              1 if codigo in retirados else 0)
             for codigo, nombre in equipos_ftf.items()],
        )
        conexion.executemany(
            """INSERT INTO partidos (jornada, fecha_jornada, fecha_partido, hora, campo, local_id, visitante_id,
                                     goles_local, goles_visitante) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)""",
            filas,
        )
        conexion.executemany(
            """INSERT INTO clasificacion_oficial (posicion, equipo_id, puntos, jugados, ganados, empatados, perdidos,
                                                goles_favor, goles_contra, sancion, posicion_anterior)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""",
            [(f.posicion, f.codigo, f.puntos, f.jugados, f.ganados, f.empatados, f.perdidos, f.goles_favor,
              f.goles_contra, f.sancion, anteriores.get(f.codigo)) for f in clasificacion],
        )
        meta = {
            "slug": equipo["slug"],
            "equipo_codigo": str(codigo_propio),
            "equipo_nombre": nombre_bonito(equipos_ftf[codigo_propio]),
            "competicion": calendario.titulo or f"{fase.competicion}, {fase.grupo}",
            "fase": fase.competicion,
            "grupo": fase.grupo,
            "codcompeticion": str(fase.codcompeticion),
            "codgrupo": str(fase.codgrupo),
            "temporada": temporada,
            "modo": equipo.get("modo", "standard"),
            "actualizado": dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds"),
        }
        conexion.executemany("INSERT INTO meta (clave, valor) VALUES (?, ?)", meta.items())
        conexion.commit()
        conexion.close()
        os.chmod(temporal, 0o644)  # legible por el servidor web
        os.replace(temporal, destino)
    finally:
        if os.path.exists(temporal):
            os.remove(temporal)

    jugados = sum(1 for fila in filas if fila[7] is not None)
    return {"competicion": meta["competicion"], "partidos": len(filas), "jugados": jugados}


def posiciones_anteriores(destino: Path, clasificacion: list[FilaClasificacion]) -> dict[int, int]:
    """Posición de cada equipo antes de la última jornada, para las flechas de sube/baja.

    Si desde la descarga anterior se han jugado partidos, la posición anterior es
    la que había entonces; si no, se conserva la que ya estaba guardada.
    """
    if not clasificacion or not destino.is_file():
        return {}
    try:
        conexion = sqlite3.connect(f"file:{destino}?mode=ro", uri=True)
        try:
            viejas = conexion.execute(
                "SELECT equipo_id, posicion, posicion_anterior, jugados FROM clasificacion_oficial").fetchall()
        finally:
            conexion.close()
    except sqlite3.Error:
        return {}
    if not viejas:
        return {}
    hay_partidos_nuevos = sum(f.jugados for f in clasificacion) != sum(fila[3] for fila in viejas)
    return {codigo: (posicion if hay_partidos_nuevos else anterior)
            for codigo, posicion, anterior, _ in viejas
            if (posicion if hay_partidos_nuevos else anterior) is not None}


def actualizar_equipo(cliente, equipo: dict, escudos: Escudos, hoy: dt.date) -> dict:
    codigo_temporada, etiqueta_temporada = temporada_actual(hoy)
    if isinstance(equipo.get("competicion_fija"), dict):
        fija = equipo["competicion_fija"]
        fases = [Fase("", int(fija["codcompeticion"]), "", int(fija["codgrupo"]))]
    else:
        pagina = cliente.obtener(URL_COMPETICIONES_EQUIPO.format(equipo=equipo["codigo_equipo"],
                                                                 temporada=codigo_temporada))
        fases = leer_fases_temporada(pagina, etiqueta_temporada)

    fase, calendario, _ = elegir_fase(cliente, fases, codigo_temporada, hoy)
    equipos_ftf, resultados, retirados = leer_tabla_cruzada(cliente.obtener(URL_TABLA_CRUZADA.format(grupo=fase.codgrupo)))
    if len(equipos_ftf) < 2:
        raise RuntimeError("la tabla cruzada no tiene equipos")

    try:
        clasificacion = leer_clasificacion_oficial(cliente.obtener(
            URL_CLASIFICACION.format(grupo=fase.codgrupo, competicion=fase.codcompeticion)))
    except Exception as error:  # sin la oficial, la web la calcula con los resultados
        print(f"AVISO {equipo['slug']}: sin clasificación oficial ({error})", file=sys.stderr)
        clasificacion = []

    CARPETA_BASES.mkdir(parents=True, exist_ok=True)
    return crear_base(CARPETA_BASES / f"{equipo['slug']}.sqlite", equipo, fase, calendario,
                      equipos_ftf, resultados, retirados, escudos, etiqueta_temporada, clasificacion)


def main() -> int:
    argumentos = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    argumentos.add_argument("slugs", nargs="*", help="equipos a actualizar (por defecto, todos)")
    argumentos.add_argument("--fuentes", type=Path, help="carpeta con páginas guardadas (solo pruebas)")
    argumentos.add_argument("--hoy", help="fecha a usar como hoy, AAAA-MM-DD (solo pruebas)")
    opciones = argumentos.parse_args()

    configuracion = json.loads(CONFIGURACION.read_text(encoding="utf-8"))
    equipos = [e for e in configuracion["equipos"] if not opciones.slugs or e["slug"] in opciones.slugs]
    hoy = dt.date.fromisoformat(opciones.hoy) if opciones.hoy else dt.date.today()
    cliente = FuentesGuardadas(opciones.fuentes) if opciones.fuentes else ClienteFTF()
    escudos = Escudos()

    estado = {}
    if ESTADO.is_file():
        try:
            estado = json.loads(ESTADO.read_text(encoding="utf-8")).get("equipos", {})
        except ValueError:
            estado = {}

    pendientes = []
    for equipo in equipos:
        ahora = dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds")
        try:
            resumen = actualizar_equipo(cliente, equipo, escudos, hoy)
            estado[equipo["slug"]] = {"ok": True, "fecha": ahora, **resumen}
            print(f"OK    {equipo['slug']:<14} {resumen['competicion']} "
                  f"({resumen['jugados']}/{resumen['partidos']} partidos jugados)")
        except Exception as error:  # se sigue con el resto de equipos
            pendientes.append(equipo["slug"])
            anterior = estado.get(equipo["slug"], {})
            estado[equipo["slug"]] = {**anterior, "ok": False, "fecha_error": ahora, "error": str(error)}
            print(f"ERROR {equipo['slug']:<14} {error}", file=sys.stderr)

    ESTADO.write_text(json.dumps({"actualizado": dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds"),
                                  "equipos": estado}, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")

    # 1 si algún equipo no se pudo actualizar (sus datos anteriores se conservan).
    if pendientes:
        print(f"Sin actualizar: {', '.join(pendientes)}", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
