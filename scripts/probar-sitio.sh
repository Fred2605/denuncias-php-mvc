#!/usr/bin/env bash
# Recorre el sitio como lo haría un navegador: lista, registra, elimina y prueba
# los accesos que deben rechazarse. Uso: bash scripts/probar-sitio.sh [url]
set -euo pipefail

BASE="${1:-http://localhost:8000}"
COOKIES="$(mktemp)"
PAGINA="$(mktemp)"
CABECERAS="$(mktemp)"
trap 'rm -f "$COOKIES" "$PAGINA" "$CABECERAS"' EXIT

falla() { echo "FALLA: $*" >&2; exit 1; }
ok() { echo "ok    $*"; }
estado() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
editar_botones() { grep -c 'btn-sm editar"' "$PAGINA" || true; }

for _ in $(seq 1 60); do
  [ "$(estado "$BASE/index.php")" = 200 ] && break
  sleep 2
done

curl -fsS -c "$COOKIES" -b "$COOKIES" -D - "$BASE/index.php" -o "$PAGINA" > "$CABECERAS" || falla "la lista no responde"
grep -q 'Gestión de denuncias' "$PAGINA" || falla "falta el título de la página"
[ "$(editar_botones)" = 22 ] || falla "se esperaban 22 denuncias y hay $(editar_botones)"
ok "lista con las 22 denuncias de ejemplo"
grep -qi '^X-Frame-Options: DENY' "$CABECERAS" || falla "falta X-Frame-Options"
! grep -qi '^X-Powered-By' "$CABECERAS" || falla "el servidor anuncia su versión de PHP"
grep -qi '^Set-Cookie:.*HttpOnly' "$CABECERAS" || falla "la cookie de sesión no es HttpOnly"
ok "cabeceras de seguridad"

TOKEN="$(grep -o 'name="csrf" value="[^"]*"' "$PAGINA" | head -1 | sed 's/.*value="//; s/"$//')"
[ -n "$TOKEN" ] || falla "no hay token CSRF en el formulario"

curl -fsS -L -c "$COOKIES" -b "$COOKIES" "$BASE/index.php?a=registrar" \
  --data-urlencode "csrf=$TOKEN" --data 'titulo=Prueba%20autom%C3%A1tica' \
  --data-urlencode 'descripcion=Registrada por scripts/probar-sitio.sh' \
  --data-urlencode 'ubicacion=Av. Prueba 123' --data-urlencode 'estado=pendiente' \
  --data-urlencode 'ciudadano=Equipo de pruebas' --data-urlencode 'telefono_ciudadano=987 654 321' \
  -o "$PAGINA"
NUEVA="$(grep -o 'Denuncia #[0-9]* registrada' "$PAGINA" | grep -o '[0-9]*')" || falla "no se registró la denuncia"
[ "$(editar_botones)" = 23 ] || falla "después de registrar se esperaban 23"
grep -q '>Prueba automática<' "$PAGINA" || falla "el título con tilde no se guardó bien"
grep -q '>987654321<' "$PAGINA" || falla "el teléfono no se guardó solo con dígitos"
ok "registra la denuncia #$NUEVA"

curl -fsS -L -c "$COOKIES" -b "$COOKIES" "$BASE/index.php?a=registrar" \
  --data-urlencode "csrf=$TOKEN" --data-urlencode 'titulo=' -o "$PAGINA"
grep -q 'Revisa los datos de la denuncia' "$PAGINA" || falla "no avisa de los datos inválidos"
grep -q 'El título es obligatorio' "$PAGINA" || falla "no explica qué campo falta"
ok "rechaza datos incompletos y explica por qué"

curl -fsS -L -c "$COOKIES" -b "$COOKIES" "$BASE/index.php?a=eliminar" \
  --data-urlencode "csrf=$TOKEN" --data-urlencode "id=$NUEVA" -o "$PAGINA"
grep -q "Denuncia #$NUEVA eliminada" "$PAGINA" || falla "no se eliminó la denuncia"
[ "$(editar_botones)" = 22 ] || falla "después de eliminar se esperaban 22"
ok "elimina la denuncia #$NUEVA"

[ "$(estado -X POST "$BASE/index.php?a=eliminar" --data "id=1")" = 403 ] || falla "POST sin token CSRF debería dar 403"
[ "$(estado "$BASE/index.php?a=eliminar&id=1")" = 405 ] || falla "eliminar por GET debería dar 405"
[ "$(estado "$BASE/index.php?a=__construct")" = 404 ] || falla "una acción desconocida debería dar 404"
[ "$(estado "$BASE/config/config.php")" = 404 ] || falla "config/ no debería verse desde la web"
ok "rechaza POST sin token (403), eliminar por GET (405), acciones desconocidas (404) y config/ (404)"

echo "todo bien"
