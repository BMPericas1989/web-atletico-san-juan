// Este archivo controla el menu hamburguesa de las paginas de categorias.
const botonMenuEquipo = document.getElementById("boton-menu-equipo");
const navegacionEquipo = document.getElementById("navegacion-equipo");
const enlacesMenuEquipo = Array.from(document.querySelectorAll(".navegacion-equipo a"));

function cerrarMenuEquipoSiEscritorio() {
  if (!botonMenuEquipo || !navegacionEquipo) {
    return;
  }

  if (window.innerWidth > 900) {
    navegacionEquipo.classList.remove("abierta");
    botonMenuEquipo.classList.remove("activo");
    botonMenuEquipo.setAttribute("aria-expanded", "false");
  }
}

if (botonMenuEquipo && navegacionEquipo) {
  // Abre y cierra el menu cuando estamos en movil o tablet pequena.
  botonMenuEquipo.addEventListener("click", () => {
    const abierto = navegacionEquipo.classList.toggle("abierta");
    botonMenuEquipo.classList.toggle("activo", abierto);
    botonMenuEquipo.setAttribute("aria-expanded", String(abierto));
  });

  // Al tocar un enlace cerramos el menu para que no se quede abierto.
  enlacesMenuEquipo.forEach((enlace) => {
    enlace.addEventListener("click", () => {
      if (window.innerWidth <= 900) {
        navegacionEquipo.classList.remove("abierta");
        botonMenuEquipo.classList.remove("activo");
        botonMenuEquipo.setAttribute("aria-expanded", "false");
      }
    });
  });

  window.addEventListener("resize", cerrarMenuEquipoSiEscritorio);
}
