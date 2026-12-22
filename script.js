// Elementos principales de la home.
const pistaCarrusel = document.getElementById("pista-carrusel");
const botonAnterior = document.getElementById("anterior");
const botonSiguiente = document.getElementById("siguiente");
const indicadores = Array.from(document.querySelectorAll(".indicador"));
const diapositivas = Array.from(document.querySelectorAll(".diapositiva-jugador"));
const botonMenu = document.getElementById("boton-menu");
const navegacionPrincipal = document.getElementById("navegacion-principal");
const enlacesMenu = Array.from(document.querySelectorAll(".navegacion a"));

let indiceActual = 0;

// Calcula cuanto se mueve el carrusel en cada paso.
function obtenerPaso() {
  if (!diapositivas.length) {
    return 0;
  }

  const estiloPista = window.getComputedStyle(pistaCarrusel);
  const separacion = parseFloat(estiloPista.gap || "0");
  return diapositivas[0].getBoundingClientRect().width + separacion;
}

// Segun el ancho de pantalla ensenamos mas o menos tarjetas.
function obtenerVisibles() {
  if (window.innerWidth <= 620) {
    return 1;
  }

  if (window.innerWidth <= 1100) {
    return 2;
  }

  return 3;
}

// Esto evita pasarnos del final del carrusel.
function obtenerMaximoIndice() {
  return Math.max(0, diapositivas.length - obtenerVisibles());
}

// Si algun dia usamos indicadores, se actualizarian aqui.
function actualizarIndicadores() {
  indicadores.forEach((indicador, indice) => {
    indicador.classList.toggle("activo", indice === indiceActual);
  });
}

// Mueve visualmente el carrusel.
function moverCarrusel() {
  if (!pistaCarrusel) {
    return;
  }

  const maximo = obtenerMaximoIndice();
  if (indiceActual > maximo) {
    indiceActual = maximo;
  }

  const desplazamiento = indiceActual * obtenerPaso();
  pistaCarrusel.style.transform = `translateX(-${desplazamiento}px)`;
  actualizarIndicadores();
}

// Cambia de tarjeta y vuelve al inicio o al final si hace falta.
function irA(indice) {
  const maximo = obtenerMaximoIndice();

  if (indice < 0) {
    indiceActual = maximo;
  } else if (indice > maximo) {
    indiceActual = 0;
  } else {
    indiceActual = indice;
  }

  moverCarrusel();
}

// Botones para pasar a la tarjeta anterior o siguiente.
botonAnterior?.addEventListener("click", () => {
  irA(indiceActual - 1);
});

botonSiguiente?.addEventListener("click", () => {
  irA(indiceActual + 1);
});

indicadores.forEach((indicador) => {
  indicador.addEventListener("click", () => {
    irA(Number(indicador.dataset.indice));
  });
});

// Recoloca el carrusel cuando cambia el tamaño de pantalla.
window.addEventListener("resize", moverCarrusel);
window.addEventListener("load", moverCarrusel);

// Si volvemos a escritorio, cerramos el menu movil.
function cerrarMenuSiEscritorio() {
  if (window.innerWidth > 900) {
    navegacionPrincipal.classList.remove("abierta");
    botonMenu.classList.remove("activo");
    botonMenu.setAttribute("aria-expanded", "false");
  }
}

function cerrarMenuMovil() {
  if (window.innerWidth <= 900) {
    navegacionPrincipal.classList.remove("abierta");
    botonMenu.classList.remove("activo");
    botonMenu.setAttribute("aria-expanded", "false");
  }
}

// Abre y cierra el menu hamburguesa.
botonMenu.addEventListener("click", () => {
  const abierto = navegacionPrincipal.classList.toggle("abierta");
  botonMenu.classList.toggle("activo", abierto);
  botonMenu.setAttribute("aria-expanded", String(abierto));
});

// En movil, al tocar un enlace, cerramos el menu.
enlacesMenu.forEach((enlace) => {
  enlace.addEventListener("click", () => {
    cerrarMenuMovil();
  });
});

window.addEventListener("resize", cerrarMenuSiEscritorio);
