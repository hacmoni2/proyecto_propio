# Préstamos ESCOM

Sistema web para solicitar, aprobar y devolver material (libros, material deportivo y escolar) con control de roles, sanciones y verificación de cuenta por correo.
Proyecto del segundo parcial de **Bases de Datos** · ESCOM, IPN · Ingeniería en Sistemas Computacionales.

## Entregables del parcial (accesos rápidos)

**1. Proyecto propio**

| Qué | Dónde |
|---|---|
| Aplicación y cómo ejecutarla | [Ejecución local](#ejecución-local) · enlace publicado: `[URL del túnel o de tu despliegue]` |
| Esquema relacional (con llaves foráneas) | [docs/modelo-relacional.md](docs/modelo-relacional.md) |
| Scripts de creación, carga y migración | [sql/01-schema.sql](sql/01-schema.sql) · [sql/02-seed.sql](sql/02-seed.sql) · [sql/03-migracion.sql](sql/03-migracion.sql) · [datos demo](sql/demo/datos_demo.sql) |
| Evidencia del registro | [docs/evidencia-registro/](docs/evidencia-registro/README.md) |
| Práctica integrada 6, 7 y 8 | [docs/normalizacion.md](docs/normalizacion.md) · [docs/algebra.md](docs/algebra.md) · [grupo de RelaX](docs/relax/README.md) · enlace: `[enlace del grupo de RelaX]` |

**2. Proyecto asignado (sismos)**

| Qué | Dónde |
|---|---|
| Fork | https://github.com/hacmoni2/Seismic_Data_Geosciences |
| Versión publicada | `[enlace de tu GitHub Pages]` · original: https://gabrielhuav.github.io/Seismic_Data_Geosciences/ |
| Instrucciones de montaje | [docs/proyecto-asignado/montaje.md](docs/proyecto-asignado/montaje.md) |
| Tres consultas con árboles, SQL y resultados | [docs/proyecto-asignado/consultas.md](docs/proyecto-asignado/consultas.md) |

**3. Artículo y exposición**

| Qué | Dónde |
|---|---|
| Referencia APA 7 y enlace al manuscrito | [docs/articulo/articulo-y-mejoras.md](docs/articulo/articulo-y-mejoras.md) |
| Dos propuestas de mejora | [docs/articulo/articulo-y-mejoras.md](docs/articulo/articulo-y-mejoras.md#mejora-1-margen-de-búsqueda-en-los-límites-de-la-región) |
| Presentación utilizada | [docs/presentacion.pdf](docs/presentacion.pdf) |
| Grabación de respaldo | `[enlace al video]` |

### Aportaciones de cada integrante

| Integrante | Aportación |
|---|---|
| `[Nombre 1]` | `[proyecto propio: ...]` |
| `[Nombre 2]` | `[proyecto asignado: ...]` |
| `[Nombre 3]` | `[artículo: ...]` |

---

## Arquitectura

```
Navegador (index.php, JavaScript)
      │  fetch + JSON
      ▼
API en PHP 8.3 (app/api/*.php, PDO)  ──►  PostgreSQL 17 (base prestamos_escom)
      │
      └─► Correo SMTP (verificación, sanciones, recuperación)
```

Tres contenedores: `db` (PostgreSQL), `web` (PHP con Apache) y `tunnel` (Cloudflare, opcional). Las credenciales se pasan al servidor como variables de entorno y nunca llegan al navegador.

## Ejecución local

Requisitos: Podman (o Docker) con Compose.

```bash
git clone https://github.com/<tu-usuario>/prestamos-escom
cd prestamos-escom
cp .env.example .env        # y edita .env con tus propios valores
podman compose up -d --build
```

Abre http://127.0.0.1:8080

**Variables de `.env`**

| Variable | Para qué |
|---|---|
| `DB_PASSWORD` | Contraseña de PostgreSQL |
| `SMTP_USER` y `SMTP_PASS` | Correo y **contraseña de aplicación** de 16 caracteres, para enviar los correos de verificación |
| `APP_URL` | Opcional: dirección pública para los enlaces de los correos |

Sin SMTP válido el registro de estudiantes **no se completa** (no sale el correo de verificación y el sistema revierte). Sirve para el resto de las funciones con el administrador de demostración.

**Cuenta de administrador de demostración** (cuenta de prueba sembrada en la base, no es un correo real): `admin@escom.ipn.mx` / `0000`. Cámbiala si expones el sistema a internet (ver [Seguridad](#seguridad)).

**Túnel público (opcional):**

```bash
podman logs -f "$(podman ps --filter 'ancestor=docker.io/cloudflare/cloudflared:latest' -q)" \
  | grep -oE 'https://[a-zA-Z0-9-]+\.trycloudflare\.com'
```

La dirección cambia en cada arranque.

**Datos de demostración (opcional)** para practicar consultas:

```bash
podman compose exec -T db psql -U admin_bd -d prestamos_escom < sql/demo/datos_demo.sql
```

**Entrar a la base:** `podman compose exec db psql -U admin_bd -d prestamos_escom`

### Dónde se guardan los datos

En el volumen `pgdata`, fuera del contenedor. Apagar o borrar contenedores no borra usuarios; `podman compose down -v` **sí borra el volumen**. Los scripts de `sql/` solo se ejecutan cuando el volumen está vacío. Quien clone el repositorio recibe una base nueva (administrador, categorías, recursos y ejemplares), no los usuarios registrados en otra máquina.

## Funciones

- Registro de estudiantes con verificación por correo (token de 10 minutos y confirmación con botón).
- Inicio de sesión por correo con roles `ESTUDIANTE`, `PERSONAL` y `ADMINISTRADOR`.
- Solicitud, aprobación, rechazo y devolución de préstamos; préstamo directo en ventanilla.
- Incidencias y bloqueo de cuentas; desbloqueo con devolución.
- Recuperación de contraseña con token de un solo uso (se guarda su hash).
- Alta de personal (solo administrador) y exportación a Excel y PDF.

## Estructura del repositorio

```
├── README.md
├── compose.yaml
├── .env.example          plantilla de variables (el .env real no se sube)
├── .gitignore
├── app/                  index.php, verificar.php, Dockerfile y api/ (15 endpoints)
├── sql/                  01-schema, 02-seed, 03-migracion y demo/
└── docs/                 modelo, normalización, álgebra, RelaX, evidencia, asignado, artículo
```

## Endpoints

| Archivo | Método | Quién | Qué hace |
|---|---|---|---|
| `registrar.php` | POST | Público | Guarda registro pendiente y envía el correo |
| `verificar.php` | GET/POST | Con token | Crea `usuario` y `estudiante` |
| `login.php` | GET `?me` / POST | Público | Inicia/cierra sesión, recupera sesión |
| `estado.php` | GET | Sesión | Datos de la pantalla según el rol |
| `solicitar.php` | POST | Estudiante | Crea solicitud y reserva ejemplar |
| `aprobar_solicitud.php` | POST | Personal y admin | Aprueba, rechaza o devuelve |
| `prestar.php` | POST | Personal y admin | Préstamo directo |
| `sancionar.php` / `desbloquear.php` | POST | Personal y admin | Incidencia y bloqueo / levantamiento |
| `registrar_personal.php` | POST | Admin | Alta de personal |
| `solicitar_recuperacion.php`, `validar_token.php`, `restablecer_password.php` | POST | Público | Recuperación de contraseña |

## Seguridad

- Consultas preparadas con PDO; contraseñas con `password_hash`; tokens aleatorios con vencimiento.
- Permisos comprobados en el servidor en cada endpoint; sesión con cookie `httponly` y regeneración de identificador.
- Los secretos van en `.env` (ignorado por Git). La base solo se publica en `127.0.0.1`.
- La cuenta de administrador de demostración usa una contraseña débil a propósito. Para exponer el sistema, genera otro hash y actualízalo:
  ```bash
  php -r "echo password_hash('NuevaClave', PASSWORD_DEFAULT);"
  ```
  ```sql
  UPDATE usuario SET password_hash = '<hash>' WHERE correo = 'admin@escom.ipn.mx';
  ```

## Cambios respecto a la versión anterior

- Secretos movidos a `.env`; puertos de base y web limitados a localhost.
- `sql/03-migracion.sql`: agrega la tabla `recuperacion_password` (la usaba el código y faltaba en el esquema), restricciones `CHECK` e índices.
- Modelo relacional con llaves foráneas, documentos de normalización y álgebra, grupo de RelaX y datos demo.
- Eliminado `tunel.txt`; sus instrucciones están en este README.

## Limitaciones conocidas y mejoras pendientes

- `usuario.activo` mezcla cuenta bloqueada y dada de baja; propuesta: columna `estado_cuenta`.
- El estado `Vencido` del préstamo existe en el esquema pero ningún proceso lo asigna.
- No hay baja de usuarios desde la página, protección CSRF ni límite de intentos de inicio de sesión.
- `incidencia.id_usuario` y `bloqueo_usuario.id_usuario` son redundantes (ver [normalización](docs/normalizacion.md)).
