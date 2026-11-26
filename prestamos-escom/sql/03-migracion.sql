-- ==========================================================
-- 03-migracion.sql
-- Cambios al esquema posteriores al volcado de 01-schema.sql.
-- Es idempotente: se puede ejecutar varias veces sin error.
-- Se ejecuta automáticamente en una instalación nueva.
-- En una base ya existente:
--   podman compose exec -T db psql -U admin_bd -d prestamos_escom < sql/03-migracion.sql
-- ==========================================================

-- 1. Tabla usada por solicitar_recuperacion.php, validar_token.php
--    y restablecer_password.php. Faltaba en 01-schema.sql.
CREATE TABLE IF NOT EXISTS public.recuperacion_password (
    id_recuperacion SERIAL PRIMARY KEY,
    id_usuario      INTEGER NOT NULL
                    REFERENCES public.usuario (id_usuario) ON DELETE CASCADE,
    token_hash      VARCHAR(128) NOT NULL UNIQUE,   -- SHA-256 del token, nunca el token
    expira_en       TIMESTAMP WITHOUT TIME ZONE NOT NULL,
    usado           BOOLEAN NOT NULL DEFAULT FALSE,
    creado_en       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 2. Restricciones de dominio que el código ya asume.
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'usuario_tipo_usuario_check') THEN
        ALTER TABLE public.usuario
            ADD CONSTRAINT usuario_tipo_usuario_check
            CHECK (tipo_usuario IN ('ESTUDIANTE', 'ADMINISTRADOR', 'PERSONAL'));
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'estudiante_semestre_check') THEN
        ALTER TABLE public.estudiante
            ADD CONSTRAINT estudiante_semestre_check
            CHECK (semestre BETWEEN 1 AND 12);
    END IF;
END $$;

-- 3. Índices para las consultas más frecuentes.
CREATE INDEX IF NOT EXISTS idx_prestamo_usuario_estado
    ON public.prestamo (id_usuario, estado);
CREATE INDEX IF NOT EXISTS idx_prestamo_activos_limite
    ON public.prestamo (fecha_limite) WHERE estado = 'Activo';
CREATE INDEX IF NOT EXISTS idx_detalle_prestamo_prestamo
    ON public.detalle_prestamo (id_prestamo);
CREATE INDEX IF NOT EXISTS idx_detalle_prestamo_ejemplar
    ON public.detalle_prestamo (id_ejemplar);
CREATE INDEX IF NOT EXISTS idx_recuperacion_usuario
    ON public.recuperacion_password (id_usuario);
