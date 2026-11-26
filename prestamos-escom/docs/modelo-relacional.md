# Modelo relacional actualizado

Diagrama con todas las llaves foráneas (en GitHub se dibuja solo). PK = llave primaria, FK = llave foránea, UK = única.

```mermaid
erDiagram
    USUARIO ||--o| ESTUDIANTE : "perfil (CASCADE)"
    USUARIO ||--o| PERSONAL_INSTITUCIONAL : "perfil (CASCADE)"
    USUARIO ||--o{ PRESTAMO : solicita
    USUARIO ||--o{ INCIDENCIA : "es sancionado"
    USUARIO ||--o{ INCIDENCIA : "registra (administrador)"
    USUARIO ||--o{ BLOQUEO_USUARIO : sufre
    USUARIO ||--o{ RECUPERACION_PASSWORD : "pide (CASCADE)"
    PRESTAMO ||--|{ DETALLE_PRESTAMO : contiene
    EJEMPLAR ||--o{ DETALLE_PRESTAMO : "se presta en"
    RECURSO ||--|{ EJEMPLAR : tiene
    CATEGORIA ||--o{ RECURSO : clasifica
    PRESTAMO ||--o{ INCIDENCIA : origina
    INCIDENCIA ||--o{ BLOQUEO_USUARIO : genera

    USUARIO {
        int id_usuario PK
        varchar nombre_completo
        varchar correo UK
        varchar password_hash
        varchar tipo_usuario "CHECK ESTUDIANTE, ADMINISTRADOR, PERSONAL"
        bool activo
    }
    ESTUDIANTE {
        varchar boleta PK
        int id_usuario FK "UK"
        varchar carrera
        int semestre "CHECK 1 a 12"
    }
    PERSONAL_INSTITUCIONAL {
        varchar numero_empleado PK
        int id_usuario FK "UK"
        varchar departamento
    }
    REGISTRO_PENDIENTE {
        int id_pendiente PK
        varchar correo UK
        varchar boleta UK
        varchar token UK
        timestamp expira_en
    }
    RECUPERACION_PASSWORD {
        int id_recuperacion PK
        int id_usuario FK
        varchar token_hash UK
        timestamp expira_en
        bool usado
    }
    CATEGORIA {
        int id_categoria PK
        varchar nombre
    }
    RECURSO {
        int id_recurso PK
        int id_categoria FK
        varchar titulo
    }
    EJEMPLAR {
        int id_ejemplar PK
        int id_recurso FK
        varchar codigo_inventario UK
        varchar estado_fisico "CHECK 5 estados"
    }
    PRESTAMO {
        int id_prestamo PK
        int id_usuario FK
        timestamp fecha_limite
        varchar estado "CHECK 5 estados"
    }
    DETALLE_PRESTAMO {
        int id_detalle PK
        int id_prestamo FK
        int id_ejemplar FK
    }
    INCIDENCIA {
        int id_incidencia PK
        int id_prestamo FK
        int id_usuario FK
        int id_administrador FK
        varchar tipo_incidencia
        bool resuelta
    }
    BLOQUEO_USUARIO {
        int id_bloqueo PK
        int id_usuario FK
        int id_incidencia FK
        bool activo
    }
```

`REGISTRO_PENDIENTE` no tiene llaves foráneas a propósito: es una tabla de paso para cuentas aún sin verificar.

## Tablas que intervienen en el registro

| Paso | Tabla | Qué se guarda |
|---|---|---|
| 1. Formulario | `registro_pendiente` | Datos capturados, hash de la contraseña, token y vencimiento (10 min) |
| 2. Verificación | `usuario` | Cuenta con rol `ESTUDIANTE` y `activo = TRUE` |
| 2. Verificación | `estudiante` | Boleta, carrera y semestre ligados al usuario |

## Integridad

- **Entidad:** toda tabla tiene PK. `correo`, `boleta`, `token` y `codigo_inventario` son únicos.
- **Dominio:** `CHECK` en `prestamo.estado`, `ejemplar.estado_fisico`, `usuario.tipo_usuario` y `estudiante.semestre`.
- **Referencial:** FK en todas las relaciones. `ON DELETE CASCADE` solo en perfiles (`estudiante`, `personal_institucional`) y en `recuperacion_password`, porque no tienen sentido sin su usuario. El resto usa la acción por omisión (`NO ACTION`): no se puede borrar un usuario con préstamos, incidencias o bloqueos, porque son historial.
- **Transacciones:** el registro (`verificar.php`), préstamos, sanciones y desbloqueos usan `BEGIN`/`COMMIT`/`ROLLBACK`; `FOR UPDATE` evita condiciones de carrera.

## Dónde están los scripts

| Archivo | Para qué |
|---|---|
| `sql/01-schema.sql` | Creación de tablas, llaves y restricciones |
| `sql/02-seed.sql` | Carga inicial: administrador, categorías, recursos y ejemplares |
| `sql/03-migracion.sql` | Cambios posteriores: tabla `recuperacion_password`, `CHECK` extra e índices |
| `sql/demo/datos_demo.sql` | Datos de prueba opcionales (para RelaX y consultas) |
