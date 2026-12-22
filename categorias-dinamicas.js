// Página de un equipo: carga clasificación, jornada y partidos desde api/competicion.php.
(() => {
  const cuerpo = document.body;
  const RUTA_API = cuerpo?.dataset.apiCompeticion || "";
  const RAIZ = cuerpo?.dataset.raiz || "../../";
  const MODO = cuerpo?.dataset.competitionMode || "standard";
  const ICONOS = `${RAIZ}images/futboltenerife/iconos`;
  const ESCUDO_GENERICO = `${RAIZ}images/futboltenerife/escudos/escudo-generico.png`;

  let jornadaActiva = null;
  let jornadaMinima = 1;
  let jornadaMaxima = 1;
  let vistaActiva = "clasificacion";
  let peticionEnCurso = null;

  const $ = (id) => document.getElementById(id);

  function escribir(id, valor) {
    const elemento = $(id);
    if (elemento) elemento.textContent = valor ?? "";
  }

  function crear(etiqueta, clase, texto) {
    const elemento = document.createElement(etiqueta);
    if (clase) elemento.className = clase;
    if (texto !== undefined) elemento.textContent = texto;
    return elemento;
  }

  // Acepta "2026-12-20" (partidos) o "20-12-2026" (fecha oficial de jornada).
  function leerFecha(texto) {
    if (!texto) return null;
    let partes = /^(\d{4})-(\d{2})-(\d{2})$/.exec(texto);
    if (partes) return new Date(Number(partes[1]), Number(partes[2]) - 1, Number(partes[3]));
    partes = /^(\d{2})-(\d{2})-(\d{4})$/.exec(texto);
    if (partes) return new Date(Number(partes[3]), Number(partes[2]) - 1, Number(partes[1]));
    return null;
  }

  function fechaLarga(texto, hora) {
    const fecha = leerFecha(texto);
    if (!fecha) return hora ? `Fecha por confirmar - ${hora}` : "Fecha por confirmar";
    const bonita = new Intl.DateTimeFormat("es-ES", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    }).format(fecha);
    const conMayuscula = bonita.charAt(0).toUpperCase() + bonita.slice(1);
    return hora ? `${conMayuscula} - ${hora}` : conMayuscula;
  }

  function fechaCorta(texto) {
    const fecha = leerFecha(texto);
    return fecha
      ? new Intl.DateTimeFormat("es-ES", { day: "numeric", month: "long", year: "numeric" }).format(fecha)
      : "";
  }

  function siglas(nombre) {
    if (!nombre) return "--";
    return nombre
      .replace(/\./g, "")
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 3)
      .map((parte) => parte[0]?.toUpperCase() ?? "")
      .join("");
  }

  function icono(src, texto) {
    const imagen = crear("img");
    imagen.src = src;
    imagen.alt = texto;
    imagen.title = texto;
    imagen.width = 18;
    imagen.height = 18;
    return imagen;
  }

  function iconosRacha(racha) {
    const contenedor = crear("div", "racha-iconos");
    if (!Array.isArray(racha) || racha.length === 0) {
      contenedor.append(crear("span", "racha-pendiente", "Sin partidos"));
      return contenedor;
    }
    racha.forEach((item) => contenedor.append(icono(`${ICONOS}/${item.icon}`, item.label)));
    return contenedor;
  }

  function movimiento(datos) {
    const contenedor = crear("div", "movimiento-tabla");
    if (!datos?.icon) {
      contenedor.classList.add("movimiento-tabla-placeholder");
      contenedor.textContent = "--";
      return contenedor;
    }
    const texto = datos.delta && datos.delta !== "-" ? `${datos.label} ${datos.delta}` : datos.label;
    contenedor.append(icono(`${ICONOS}/${datos.icon}`, texto), crear("span", "", datos.delta ?? "-"));
    return contenedor;
  }

  function claseRegional(posicion) {
    if (posicion === 1) return "estado-regional-ascenso";
    if (posicion >= 2 && posicion <= 4) return "estado-regional-promocion";
    if (posicion === 5) return "estado-regional-condicionado";
    if (posicion >= 17) return "estado-regional-descenso";
    return "";
  }

  function pintarResumen(datos) {
    const resumen = datos.summary;
    escribir("subtitulo-competicion", datos.meta.competition || "Temporada en curso");
    escribir("resumen-posicion", `${resumen.position}º`);
    escribir("resumen-puntos", String(resumen.points));
    escribir("resumen-jugados", String(resumen.played));
    const racha = $("racha-actual");
    if (racha) racha.replaceChildren(iconosRacha(resumen.form));
    escribir(
      "balance-general",
      resumen.played === 0
        ? "Todavía sin partidos jugados"
        : `${resumen.won} victorias, ${resumen.drawn} empates y ${resumen.lost} derrotas`
    );
  }

  function pintarSiguientePartido(datos) {
    const partido = datos.nextMatch;
    if (partido.status !== "scheduled") {
      escribir("siguiente-rival", "Sin partido publicado");
      escribir("siguiente-fecha", "Pendiente");
      escribir("siguiente-contexto", partido.message || "");
      ["siguiente-condicion", "siguiente-rival-detalle", "siguiente-estado"].forEach((id) => escribir(id, "-"));
      return;
    }
    const rival = partido.condition === "local" ? partido.away : partido.home;
    escribir("siguiente-rival", rival);
    escribir("siguiente-fecha", fechaLarga(partido.date, partido.time));
    escribir("siguiente-contexto", `Jornada ${partido.jornada} - ${partido.home} vs ${partido.away}`);
    escribir("siguiente-condicion", partido.condition === "local" ? "Local" : "Visitante");
    escribir("siguiente-rival-detalle", rival);
    escribir("siguiente-estado", partido.venue || "Por confirmar");
  }

  function pintarUltimoPartido(datos) {
    const partido = datos.lastMatch;
    if (partido.result.code === "pending") {
      escribir("ultimo-rival", "Sin partidos jugados");
      escribir("ultimo-local-abbr", "--");
      escribir("ultimo-visitante-abbr", "--");
      escribir("ultimo-marcador", "-");
      escribir("ultimo-lectura", partido.message || "");
      ["ultimo-fecha", "ultimo-resultado", "ultimo-resumen"].forEach((id) => escribir(id, "-"));
      return;
    }
    const rival = partido.home === datos.meta.team ? partido.away : partido.home;
    escribir("ultimo-rival", rival);
    escribir("ultimo-local-abbr", siglas(partido.home));
    escribir("ultimo-visitante-abbr", siglas(partido.away));
    escribir("ultimo-marcador", `${partido.homeGoals} - ${partido.awayGoals}`);
    escribir("ultimo-lectura", `${partido.result.label} en la jornada ${partido.jornada}.`);
    escribir("ultimo-fecha", fechaLarga(partido.date, partido.time));
    escribir("ultimo-resultado", partido.result.label);
    escribir("ultimo-resumen", `${partido.home} ${partido.homeGoals} - ${partido.awayGoals} ${partido.away}`);
  }

  function pintarClasificacion(datos) {
    const cuerpoTabla = $("clasificacion-body");
    if (!cuerpoTabla) return;

    const filas = datos.classification.map((equipo) => {
      const fila = crear("tr");
      if (equipo.isCurrentTeam) fila.classList.add("fila-equipo-actual");
      if (MODO === "regional") {
        const clase = claseRegional(Number(equipo.position));
        if (clase) fila.classList.add(clase);
      }

      const celda = (contenido, clase) => {
        const td = crear("td", clase || "");
        if (contenido instanceof Node) td.append(contenido);
        else td.textContent = String(contenido);
        return td;
      };

      const nombre = crear("div", "equipo-tabla");
      const escudo = crear("img");
      escudo.src = equipo.crest ? `${RAIZ}${equipo.crest}` : ESCUDO_GENERICO;
      escudo.alt = "";
      escudo.width = 28;
      escudo.height = 28;
      escudo.loading = "lazy";
      escudo.addEventListener("error", () => { escudo.src = ESCUDO_GENERICO; }, { once: true });
      nombre.append(escudo, crear("span", "", equipo.team));

      fila.append(
        celda(equipo.position),
        celda(nombre),
        celda(movimiento(equipo.movement), "columna-movil"),
        celda(movimiento(equipo.movement), "columna-escritorio"),
        celda(iconosRacha(equipo.form), "columna-escritorio"),
        celda(equipo.points),
        celda(equipo.played),
        celda(equipo.won, "columna-escritorio"),
        celda(equipo.drawn, "columna-escritorio"),
        celda(equipo.lost, "columna-escritorio"),
        celda(equipo.goalsFor, "columna-escritorio"),
        celda(equipo.goalsAgainst, "columna-escritorio"),
        celda(`${equipo.goalDifference > 0 ? "+" : ""}${equipo.goalDifference}`, "columna-escritorio")
      );
      return fila;
    });

    cuerpoTabla.replaceChildren(...filas);
  }

  function pintarJornada(datos) {
    const jornada = datos.currentRound;
    const contenedor = $("resultados-jornada");
    if (!contenedor) return;

    escribir("jornada-actual-titulo", jornada.label);
    if (!jornada.matches.length) {
      escribir("jornada-actual-subtitulo", "");
      const vacio = crear("article", "resultado-jornada-vacio");
      vacio.append(crear("strong", "", "Sin partidos"), crear("p", "", "No hay partidos publicados para esta jornada."));
      contenedor.replaceChildren(vacio);
      return;
    }

    const fechaOficial = fechaCorta(jornada.officialDate);
    escribir(
      "jornada-actual-subtitulo",
      `${jornada.matches.length} partidos${fechaOficial ? ` - fecha oficial: ${fechaOficial}` : ""}`
    );

    const tarjetas = jornada.matches.map((partido) => {
      const tarjeta = crear("article", "tarjeta-resultado-jornada");
      if (partido.involvesCurrentTeam) tarjeta.classList.add("tarjeta-resultado-jornada--actual");
      if (partido.played) tarjeta.classList.add("tarjeta-resultado-jornada--jugado");

      const cabecera = crear("div", "cabecera-resultado-jornada");
      const metaDatos = crear("div", "meta-resultado-jornada");
      const etiquetas = crear("div", "etiquetas-resultado-jornada");
      if (partido.isToday) etiquetas.append(crear("span", "estado-jornada estado-jornada--hoy", "HOY"));
      if (partido.played) etiquetas.append(crear("span", "estado-jornada estado-jornada--jugado", "JUGADO"));
      metaDatos.append(crear("span", "", partido.isToday ? "Hoy" : fechaLarga(partido.date)), etiquetas);
      cabecera.append(metaDatos, crear("span", "", partido.time || "Hora por confirmar"));

      const marcador = crear("div", "marcador-jornada");
      const local = crear("div", "equipo-jornada equipo-jornada--local");
      local.append(crear("strong", "", partido.home));
      const centro = crear("div", `marcador-jornada-centro${partido.played ? " marcador-jornada-centro--jugado" : ""}`);
      centro.append(
        crear("span", "", String(partido.homeGoals ?? "-")),
        crear("span", "", "-"),
        crear("span", "", String(partido.awayGoals ?? "-"))
      );
      const visitante = crear("div", "equipo-jornada equipo-jornada--visitante");
      visitante.append(crear("strong", "", partido.away));
      marcador.append(local, centro, visitante);

      tarjeta.append(cabecera, marcador, crear("p", "campo-resultado-jornada", partido.venue || "Campo por confirmar"));
      return tarjeta;
    });

    contenedor.replaceChildren(...tarjetas);
  }

  function actualizarNota(datos) {
    const actualizado = datos?.meta?.updatedAt ? new Date(datos.meta.updatedAt) : null;
    const cuando =
      actualizado && !Number.isNaN(actualizado.getTime())
        ? ` Actualizado el ${new Intl.DateTimeFormat("es-ES", { dateStyle: "long", timeStyle: "short" }).format(actualizado)}.`
        : "";
    escribir("nota-clasificacion", `Datos oficiales de la Federación Tinerfeña de Fútbol.${cuando}`);
  }

  function cambiarVista(vista) {
    vistaActiva = vista;
    document.querySelectorAll(".boton-vista-clasificacion").forEach((boton) => {
      const activa = boton.dataset.view === vista;
      boton.classList.toggle("activa", activa);
      boton.setAttribute("aria-pressed", String(activa));
    });
    const panelClasificacion = $("panel-clasificacion");
    const panelJornada = $("panel-jornada");
    if (panelClasificacion) panelClasificacion.hidden = vista !== "clasificacion";
    if (panelJornada) panelJornada.hidden = vista !== "jornada";
  }

  function actualizarControles() {
    escribir("clasificacion-jornada-titulo", `Clasificación tras la jornada ${jornadaActiva}`);
    escribir("clasificacion-jornada-estado", `Jornada ${jornadaActiva} de ${jornadaMaxima}`);
    escribir("resultados-jornada-estado", `Jornada ${jornadaActiva} de ${jornadaMaxima}`);
    document.querySelectorAll(".boton-cambiar-jornada").forEach((boton) => {
      const destino = jornadaActiva + Number(boton.dataset.cambio || 0);
      boton.disabled = destino < jornadaMinima || destino > jornadaMaxima;
    });
  }

  async function pedirDatos(jornada) {
    peticionEnCurso?.abort();
    peticionEnCurso = new AbortController();
    const separador = RUTA_API.includes("?") ? "&" : "?";
    const url = jornada ? `${RUTA_API}${separador}jornada=${jornada}` : RUTA_API;
    const respuesta = await fetch(url, {
      headers: { Accept: "application/json" },
      signal: peticionEnCurso.signal,
    });
    const datos = await respuesta.json().catch(() => null);
    if (!respuesta.ok || !datos || datos.error) {
      throw new Error(datos?.message || "No se pudieron cargar los datos de competición.");
    }
    return datos;
  }

  function pintarPagina(datos) {
    jornadaActiva = Number(datos.meta.jornadaActual);
    jornadaMinima = Number(datos.meta.minJornada);
    jornadaMaxima = Number(datos.meta.maxJornada);
    pintarResumen(datos);
    pintarSiguientePartido(datos);
    pintarUltimoPartido(datos);
    pintarClasificacion(datos);
    pintarJornada(datos);
    actualizarNota(datos);
    actualizarControles();
    cambiarVista(vistaActiva);
  }

  function pintarError(mensaje) {
    escribir("resumen-posicion", "-");
    escribir("racha-actual", "Sin datos");
    escribir("balance-general", "Datos no disponibles");
    escribir("siguiente-rival", "Sin datos");
    escribir("siguiente-fecha", "-");
    escribir("ultimo-rival", "Sin datos");
    escribir("clasificacion-jornada-titulo", "Clasificación no disponible");
    escribir("jornada-actual-titulo", "Jornada no disponible");
    escribir("nota-clasificacion", mensaje);
    document.querySelectorAll(".boton-cambiar-jornada").forEach((boton) => { boton.disabled = true; });
    const contenedor = $("resultados-jornada");
    if (contenedor) {
      const vacio = crear("article", "resultado-jornada-vacio");
      vacio.append(crear("strong", "", "Datos no disponibles"), crear("p", "", mensaje));
      contenedor.replaceChildren(vacio);
    }
  }

  async function cargar(jornada) {
    try {
      pintarPagina(await pedirDatos(jornada));
    } catch (error) {
      if (error?.name === "AbortError") return;
      pintarError(error instanceof Error ? error.message : "No se pudieron cargar los datos de competición.");
    }
  }

  function iniciar() {
    if (!RUTA_API) return;

    document.querySelectorAll(".boton-vista-clasificacion").forEach((boton) => {
      boton.addEventListener("click", () => cambiarVista(boton.dataset.view || "clasificacion"));
    });
    document.querySelectorAll(".boton-cambiar-jornada").forEach((boton) => {
      boton.addEventListener("click", () => {
        const destino = jornadaActiva + Number(boton.dataset.cambio || 0);
        if (destino >= jornadaMinima && destino <= jornadaMaxima) cargar(destino);
      });
    });

    cambiarVista("clasificacion");
    cargar(null);
  }

  document.addEventListener("DOMContentLoaded", iniciar);
})();
