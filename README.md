# Denuncias · PHP con MVC

[![Pruebas](https://github.com/Fred2605/denuncias-php-mvc/actions/workflows/pruebas.yml/badge.svg)](https://github.com/Fred2605/denuncias-php-mvc/actions/workflows/pruebas.yml)

Sistema web para que una municipalidad registre las denuncias de los vecinos (un bache, un semáforo malogrado, ruido) y siga cada una hasta resolverla. Está escrito en PHP sin framework, con un MVC propio, PDO y MySQL. La interfaz usa AdminLTE y DataTables.

![Lista de denuncias con el resumen por estado](docs/capturas/lista.png)

## Qué hace

- **Lista de denuncias** con búsqueda, orden y paginación en español. La más reciente va primero.
- **Resumen por estado:** las tarjetas cuentan las pendientes, en proceso y resueltas. Al tocar una tarjeta, la lista muestra solo ese estado.
- **Registrar y editar** en una ventana. Si falta un dato, la ventana se vuelve a abrir con lo que se había escrito y el mensaje junto al campo.
- **Eliminar** pide confirmación y muestra el título de la denuncia.
- **En el celular** la tabla deja a la vista el título, el estado y los botones. El resto aparece al tocar la fila.

| Datos incompletos | En el celular |
|---|---|
| ![Formulario de registro con el error del teléfono](docs/capturas/registrar-con-errores.png) | ![La lista en un celular, con una fila abierta](docs/capturas/celular.png) |

## Cómo está hecho

```mermaid
flowchart LR
    N[Navegador] --> I[public/index.php]
    I --> A[Aplicacion<br/>ruta, método y token CSRF]
    A --> C[DenunciaController]
    C --> V[ValidadorDenuncia]
    C --> M[DenunciaModel<br/>PDO]
    M --> B[(MySQL)]
    C --> R[Respuesta<br/>vista o redirección]
```

- **Una sola entrada pública.** El servidor web apunta a `public/`, así que `config/`, `models/` y el resto no se pueden pedir por URL.
- **Rutas en una lista** (`routes/routes.php`) que separa lo que se pide con GET de lo que se envía con POST. Una acción que no está en la lista no se ejecuta.
- **El controlador no imprime nada:** devuelve una `Respuesta` (una vista o una redirección). Por eso se puede probar sin servidor web.
- **Después de guardar, redirige** (303, patrón POST/redirección/GET). Recargar la página no vuelve a enviar el formulario. El mensaje de resultado viaja en la sesión y se muestra una sola vez.

## Seguridad: qué cambió desde la primera versión

| Antes | Ahora |
|---|---|
| `?c=` cargaba cualquier archivo de `controllers/` y `?a=` llamaba a cualquier método público | Solo se atienden las acciones de la lista. Lo demás responde 404, y una acción pedida con el método equivocado, 405 |
| Eliminar era un enlace GET, sin protección contra envíos desde otros sitios | Registrar, editar y eliminar van por POST con un token CSRF. Sin el token responde 403 |
| Los datos se imprimían sin escapar, y la lista entera iba como JSON dentro de un `<script>`: un título con HTML se ejecutaba (XSS) | Todo pasa por `e()` (`htmlspecialchars`). El formulario de edición lee atributos `data-*` ya escapados |
| No se validaba nada | Campos obligatorios, largos máximos, estado de una lista fija y teléfono de 7 a 15 dígitos. La tabla tiene además un `CHECK` sobre el estado |
| Usuario y clave de la base escritos en el código | Se leen de variables de entorno |
| Un error de la base mostraba el mensaje de MySQL, y una ruta inválida terminaba en un error fatal de PHP | Páginas de error en español sin detalles técnicos. El detalle va al registro del servidor |

Además envía cabeceras de seguridad (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`), oculta la versión de PHP y marca la cookie de sesión como `HttpOnly` y `SameSite=Lax`.

**Falta para usarlo con datos reales:** un inicio de sesión, porque la lista muestra nombres y teléfonos.

## Cómo ejecutarlo

### Con Docker (recomendado)

```bash
docker compose up --build
```

Abre http://localhost:8000. La primera vez, MySQL crea la tabla y carga 22 denuncias de ejemplo, todas ficticias (`database/`).

- Si el puerto 8000 está ocupado: `PUERTO=8090 docker compose up --build`
- Para borrar la base y empezar de nuevo: `docker compose down --volumes`

### Sin Docker, con SQLite

Necesitas PHP 8.2 o más nuevo, con `pdo_sqlite` y `mbstring`.

```bash
php scripts/crear-sqlite.php
DB_DSN="sqlite:$PWD/denuncias.sqlite" php -S localhost:8000 -t public
```

En PowerShell, la segunda línea se escribe así: `$env:DB_DSN = "sqlite:$PWD/denuncias.sqlite"; php -S localhost:8000 -t public`

### Con tu propio MySQL

Crea la base y carga los dos archivos de `database/`, en orden. Luego define `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASSWORD`, y levanta `public/` con Apache, Nginx o `php -S`.

## Pruebas

```bash
composer install
vendor/bin/phpunit
```

- **Validador:** obligatorios con mensajes en español, largos contados en caracteres (no en bytes), estados permitidos, teléfonos, valores que no son texto o no son UTF-8.
- **Modelo:** consultas reales sobre SQLite en memoria (registrar, listar y filtrar, contar por estado, actualizar sin cambios, eliminar uno que ya no existe).
- **Aplicación:** rutas permitidas, 404 y 405, token CSRF, el mensaje que se muestra una sola vez, el formulario que vuelve con lo escrito, el escape de HTML y el error sin detalles cuando no hay base.

`scripts/probar-sitio.sh` recorre con `curl` el sitio ya levantado: lista, registra, rechaza datos incompletos, elimina, revisa las cabeceras y comprueba los accesos que deben rechazarse.

GitHub Actions corre PHPUnit con PHP 8.2 y 8.4. Luego levanta todo con Docker Compose y MySQL y ejecuta `scripts/probar-sitio.sh`.

## Estructura

```
├── public/         index.php (única entrada) y favicon
├── core/           Aplicacion (rutas y CSRF), Respuesta, Vista, Flash, Csrf
├── controllers/    DenunciaController
├── models/         DenunciaModel (PDO) y ValidadorDenuncia
├── views/          Diseño, lista con ventanas y página de error
├── routes/         Acciones permitidas por método HTTP
├── config/         Configuración desde variables de entorno y conexión PDO
├── database/       Esquema MySQL y datos de ejemplo
├── tests/          PHPUnit
├── scripts/        Prueba del sitio con curl y base SQLite de ejemplo
├── docker-compose.yml
└── Dockerfile
```

## Historia

La primera versión (octubre de 2024) fue un ejercicio de PHP con MVC. En diciembre de 2026 se rehízo:

- se corrigieron los problemas de seguridad de la tabla;
- se agregaron validación, el resumen por estado, el filtro, la vista para celular, pruebas, Docker Compose e integración continua;
- los datos de ejemplo se reemplazaron por otros ficticios.
