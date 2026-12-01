-- ==========================================================
-- Datos de DEMOSTRACIÓN (no se cargan automáticamente).
-- Sirven para practicar consultas y para el grupo de RelaX.
--   podman compose exec -T db psql -U admin_bd -d prestamos_escom < sql/demo/datos_demo.sql
-- Todas las cuentas demo usan la contraseña 0000.
-- ==========================================================
INSERT INTO public.usuario (id_usuario, nombre_completo, correo, password_hash, tipo_usuario, activo) VALUES
 (101, 'Ana Prueba',  'ana@alumno.ipn.mx',   '$2y$10$6oPtflajjA8E6fu8f0ztyufIlcVi.FBYdTyYRJHPx5Yh8O1FWx0Cm', 'ESTUDIANTE', TRUE),
 (102, 'Luis Prueba', 'luis@alumno.ipn.mx',  '$2y$10$6oPtflajjA8E6fu8f0ztyufIlcVi.FBYdTyYRJHPx5Yh8O1FWx0Cm', 'ESTUDIANTE', TRUE),
 (103, 'Marta Prueba','marta@alumno.ipn.mx', '$2y$10$6oPtflajjA8E6fu8f0ztyufIlcVi.FBYdTyYRJHPx5Yh8O1FWx0Cm', 'ESTUDIANTE', TRUE);

INSERT INTO public.estudiante (boleta, id_usuario, carrera, semestre) VALUES
 ('2024630001', 101, 'ISC', 3),
 ('2024630002', 102, 'ISC', 3),
 ('2024630003', 103, 'ISC', 5);

INSERT INTO public.prestamo (id_prestamo, id_usuario, fecha_solicitud, fecha_limite, fecha_devolucion_real, estado) VALUES
 (101, 101, NOW() - INTERVAL '1 day',  NOW() + INTERVAL '2 days', NULL,                      'Activo'),
 (102, 101, NOW() - INTERVAL '10 days', NOW() - INTERVAL '8 days', NOW() - INTERVAL '8 days', 'Devuelto'),
 (103, 102, NOW(),                      NOW() + INTERVAL '3 days', NULL,                      'En espera'),
 (104, 101, NOW() - INTERVAL '20 days', NOW() - INTERVAL '18 days', NOW() - INTERVAL '18 days', 'Devuelto');

INSERT INTO public.detalle_prestamo (id_detalle, id_prestamo, id_ejemplar) VALUES
 (101, 101, 3),    -- Ana: libro de Bases de Datos (Biblioteca)
 (102, 102, 4),    -- Ana: balón de básquetbol (Deportivo)
 (103, 103, 7),    -- Luis: balón de básquetbol, solicitud en espera
 (104, 104, 27);   -- Ana: regla T (Escolar)

-- Estado físico coherente con los préstamos.
UPDATE public.ejemplar SET estado_fisico = 'Prestado'  WHERE id_ejemplar = 3;
UPDATE public.ejemplar SET estado_fisico = 'Reservado' WHERE id_ejemplar = 7;

-- Alinear las secuencias para que los INSERT normales de la aplicación no choquen.
SELECT setval('public.usuario_id_usuario_seq',           GREATEST((SELECT MAX(id_usuario)  FROM public.usuario), 1));
SELECT setval('public.prestamo_id_prestamo_seq',         GREATEST((SELECT MAX(id_prestamo) FROM public.prestamo), 1));
SELECT setval('public.detalle_prestamo_id_detalle_seq',  GREATEST((SELECT MAX(id_detalle)  FROM public.detalle_prestamo), 1));
