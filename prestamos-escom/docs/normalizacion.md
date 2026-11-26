# Normalización (práctica integrada 6, 7 y 8)

> Revisa este documento y ajústalo con tus palabras: es la base para explicar la decisión en la exposición.

## 1. Decisión de normalización: separar el perfil del usuario

**Punto de partida (relación única, no normalizada):**

`USUARIO_PLANO(id_usuario, nombre_completo, correo, password_hash, tipo_usuario, activo, boleta, carrera, semestre, numero_empleado, departamento)`

Problemas: un administrador tendría `boleta`, `carrera` y `semestre` en `NULL`; un estudiante tendría `numero_empleado` y `departamento` en `NULL`; y los atributos de perfil no dependen del usuario en general sino de su tipo de perfil.

### Dependencias funcionales

| # | Dependencia |
|---|---|
| DF1 | `id_usuario → nombre_completo, correo, password_hash, tipo_usuario, activo` |
| DF2 | `correo → id_usuario` (el correo es único) |
| DF3 | `boleta → id_usuario, carrera, semestre` |
| DF4 | `id_usuario → boleta` (solo para estudiantes; un usuario tiene una boleta) |
| DF5 | `numero_empleado → id_usuario, departamento` |
| DF6 | `id_usuario → numero_empleado` (solo para personal) |

### Claves candidatas

- `USUARIO`: `{id_usuario}` y `{correo}`. Se eligió `id_usuario` como PK.
- `ESTUDIANTE`: `{boleta}` y `{id_usuario}`. PK: `boleta`.
- `PERSONAL_INSTITUCIONAL`: `{numero_empleado}` y `{id_usuario}`. PK: `numero_empleado`.

### Camino hasta 3FN

1. **1FN:** todos los atributos son atómicos (no hay listas en una celda). Se cumple.
2. **2FN:** con PK simple no hay dependencias parciales. Se cumple en todas las tablas con PK de un solo atributo.
3. **3FN:** en la relación plana, `carrera` y `semestre` dependen de `boleta`, y `boleta` depende de `id_usuario` (dependencia transitiva `id_usuario → boleta → carrera`). Se **descompone**:
   - `USUARIO(id_usuario, nombre_completo, correo, password_hash, tipo_usuario, activo)`
   - `ESTUDIANTE(boleta, id_usuario, carrera, semestre)`
   - `PERSONAL_INSTITUCIONAL(numero_empleado, id_usuario, departamento)`
4. La descomposición **no pierde información** (se recupera con la reunión natural por `id_usuario`) y **conserva las dependencias**.

### Comprobación de FNBC

FNBC exige que el determinante de cada dependencia sea superclave.

| Tabla | Determinantes | ¿Superclave? |
|---|---|---|
| `usuario` | `id_usuario`, `correo` | Sí, ambas son claves candidatas |
| `estudiante` | `boleta`, `id_usuario` | Sí |
| `personal_institucional` | `numero_empleado`, `id_usuario` | Sí |

Las tres están en **FNBC**.

## 2. Otras decisiones de diseño que ya cumplen 3FN

- `detalle_prestamo` separa los ejemplares de cada préstamo: es la tabla de la relación muchos a muchos entre `prestamo` y `ejemplar`.
- `recurso` y `ejemplar` están separados: el título y el autor dependen del recurso, no de cada copia física (evita dependencia parcial y redundancia).
- `categoria` está separada de `recurso`: evita la dependencia transitiva `id_ejemplar → id_recurso → categoría`.

## 3. Hallazgos honestos (para responder si preguntan)

**a) `incidencia.id_usuario` es redundante.** En `incidencia` se cumple `id_incidencia → id_prestamo` y `id_prestamo → id_usuario` (a través de `prestamo`). Como `id_usuario` es un atributo no clave determinado por otro atributo no clave (`id_prestamo`), hay una **dependencia transitiva y la tabla no está en 3FN**. En el código (`sancionar.php`) siempre se copia el `id_usuario` del préstamo. Lo mismo ocurre con `bloqueo_usuario.id_usuario` respecto a `id_incidencia`.
   - *Por qué se dejó:* consulta directa de "incidencias de un usuario" sin reunir con `prestamo`.
   - *Cómo se corregiría:* quitar la columna y obtenerla con una reunión, o agregar una restricción compuesta que garantice que coincidan.

**b) `registro_pendiente` mezcla campos de estudiante y de personal** (`boleta`, `carrera`, `semestre`, `numero_empleado`, `departamento`), con muchos `NULL`. Cumple FNBC (sus determinantes `id_pendiente`, `correo`, `boleta` y `token` son claves), pero es una tabla de **paso** que se vacía; se aceptó esa desnormalización por simplicidad.

**c) `usuario.activo` tiene dos significados** (cuenta bloqueada por sanción o dada de baja). No es una violación de forma normal, es una limitación de diseño. Mejora: columna `estado_cuenta` con `CHECK`.
