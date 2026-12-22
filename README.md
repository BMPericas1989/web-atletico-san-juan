# Web del Atlético San Juan

Web del club con la clasificación, los resultados y el próximo partido de cada equipo federado, sacados automáticamente de la Federación Tinerfeña de Fútbol (ftf.es).

## Cómo está hecha

- **PHP 8.1 o superior** con la extensión `pdo_sqlite`. No usa framework ni base de datos externa.
- **Python 3.10 o superior**, solo con la librería estándar, para descargar los datos de la FTF.

```
index.php                 Portada
categorias/<equipo>/      Página de cada equipo
api/competicion.php       Datos de un equipo en JSON (los usa categorias-dinamicas.js)
aplicacion/               Código PHP y textos (no público)
  datos/general.php       Datos del club: nombre, correo, redes, patrocinador...
  datos/categorias.php    Textos de la portada y de cada equipo (entrenadores, horarios...)
  competicion.php         Cálculo de clasificación, racha y partidos
  vistas/                 Plantillas comunes
datos/ (no público)
  competiciones.json      Equipos del club y su código en la FTF
  escudos.json            Escudos que no se adivinan por el nombre
  competiciones/*.sqlite  Un archivo por equipo, generado por el actualizador
herramientas/actualizar_ftf.py   Descarga los datos de la FTF
```

## Actualización de los datos

`herramientas/actualizar_ftf.py` hace, para cada equipo de `datos/competiciones.json`:

1. Busca en la FTF en qué competición y grupo juega esta temporada. Si hay varias fases (1ª fase, segunda fase...), elige la más reciente que ya haya empezado. Al cambiar de temporada o de fase no hay que tocar nada.
2. Descarga el calendario y la tabla cruzada del grupo.
3. Genera `datos/competiciones/<equipo>.sqlite`. Si algo falla, se conserva la base anterior y se sigue con el resto de equipos. El resultado queda en `datos/estado-actualizacion.json`.

Se ejecuta solo en GitHub Actions (`.github/workflows/actualizar-ftf.yml`) cada mañana y varias veces las tardes de fin de semana, y guarda los cambios en el repositorio. También se puede lanzar a mano desde la pestaña *Actions* o en un ordenador:

```
python herramientas/actualizar_ftf.py            # todos los equipos
python herramientas/actualizar_ftf.py alevin-a   # solo uno
```

### Añadir o quitar un equipo

1. Añade o quita su entrada en `datos/competiciones.json` (`slug`, `codigo_equipo` de la FTF y `nombre`).
2. Crea o borra la carpeta `categorias/<slug>/` con un `index.php` igual que el de los demás equipos.
3. Si quieres, añade su descripción y cuerpo técnico en `aplicacion/datos/categorias.php`, y su tarjeta en la portada.

El código de un equipo se ve en la dirección de su ficha en ftf.es (`Codigo_Equipo=...`).

## Probar en local

```
php -S localhost:8000
```

y abre http://localhost:8000.

## Publicar

Sube todo el contenido del repositorio a la carpeta pública del hosting. Las carpetas `aplicacion/`, `datos/` y `herramientas/` quedan bloqueadas por los `.htaccess` (servidores Apache). Si el hosting usa nginx, hay que bloquearlas en su configuración.

Cuando la web tenga dominio, ponlo en `url_publica` de `aplicacion/datos/general.php` para que buscadores y redes sociales muestren bien los enlaces.
