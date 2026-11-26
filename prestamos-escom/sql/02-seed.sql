--
-- PostgreSQL database dump
--

\restrict vsUuS2w7D3tsbO09WrK7r6Hw4m6exIwblOkIN4RdKykIdAJxgws8MSja0ZAu6H4

-- Dumped from database version 17.12
-- Dumped by pg_dump version 17.12

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Data for Name: usuario; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.usuario (id_usuario, nombre_completo, correo, password_hash, tipo_usuario, activo) VALUES (17, 'Administrador ESCOM', 'admin@escom.ipn.mx', '$2y$10$6oPtflajjA8E6fu8f0ztyufIlcVi.FBYdTyYRJHPx5Yh8O1FWx0Cm', 'ADMINISTRADOR', true);


--
-- Data for Name: prestamo; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: incidencia; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: bloqueo_usuario; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: categoria; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.categoria (id_categoria, nombre, descripcion) VALUES (2, 'Biblioteca y Consulta', 'Libros de texto, manuales técnicos, consulta y guías académicas');
INSERT INTO public.categoria (id_categoria, nombre, descripcion) VALUES (3, 'Material Deportivo', 'Balones, redes, postes compartidos, conos y equipo físico del campus');
INSERT INTO public.categoria (id_categoria, nombre, descripcion) VALUES (4, 'Material Escolar', 'Calculadoras científicas, juegos de geometría, reglas T y útiles de apoyo');


--
-- Data for Name: recurso; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (2, 2, 'Fundamentos de Bases de Datos', 'Libro de consulta sobre modelo relacional y SQL', 'Elmasri / Navathe');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (3, 3, 'Balón de Básquetbol No. 7', 'Balón para cancha interior/exterior', 'Molten');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (4, 3, 'Balón de básquetbol No. 6 (Femenil)', 'Balón reglamentario femenil de agarre compuesto', 'Molten');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (6, 4, 'Regla T de dibujo técnico', 'Regla graduada de 60 cm para trazos y planos', 'Staedtler');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (7, 2, 'Inteligencia Artificial: Un Enfoque Moderno', 'Búsqueda, razonamiento, aprendizaje y agentes', 'Russell & Norvig');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (8, 4, 'Calculadora científica programable', 'Para cálculo, álgebra lineal, probabilidad y prácticas', 'Casio');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (9, 3, 'Red de voleibol profesional', 'Red con cable tensor para partidos y entrenamientos', 'Mikasa');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (10, 3, 'Tubos / postes compartidos para red de voleibol', 'Par de tubos desmontables anclados/adaptados a cancha de básquetbol', 'Almacén Deportivo ESCOM');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (11, 3, 'Conos de agilidad y demarcación', 'Conos flexibles para circuitos, olas y desplazamientos', 'Genérico Deportivo');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (12, 3, 'Mancuernas / pesas de apoyo', 'Pares de mancuernas ligeras y medias para acondicionamiento', 'Cap Barbell');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (13, 4, 'Bata de laboratorio', 'Bata blanca de algodón para prácticas y talleres', 'Almacén Escolar');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (15, 4, 'Juego de geometría técnico', 'Regla, escuadras, transportador y compás de precisión', 'Maped / Staedtler');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (16, 2, 'Cálculo: Trascendentes Tempranas', 'Ejemplar de consulta en sala y préstamo corto', 'James Stewart');
INSERT INTO public.recurso (id_recurso, id_categoria, titulo, descripcion, autor_o_marca) VALUES (17, 3, 'Balón de fútbol No. 5', 'Balón cosido/termosellado para fútbol rápido o soccer', 'Adidas / Voit');


--
-- Data for Name: ejemplar; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (3, 2, 'BIB-BD-001', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (4, 3, 'DEP-BASQ-001', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (5, 2, 'BIB-BDAT-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (6, 2, 'BIB-BDAT-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (7, 3, 'DEP-BAS7-12', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (8, 3, 'DEP-BAS7-11', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (9, 3, 'DEP-BAS7-10', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (10, 3, 'DEP-BAS7-09', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (11, 3, 'DEP-BAS7-08', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (12, 3, 'DEP-BAS7-07', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (13, 3, 'DEP-BAS7-06', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (14, 3, 'DEP-BAS7-05', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (15, 3, 'DEP-BAS7-04', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (16, 3, 'DEP-BAS7-03', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (17, 3, 'DEP-BAS7-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (18, 3, 'DEP-BAS7-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (19, 4, 'DEP-BAS6-06', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (20, 4, 'DEP-BAS6-05', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (21, 4, 'DEP-BAS6-04', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (22, 4, 'DEP-BAS6-03', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (23, 4, 'DEP-BAS6-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (24, 4, 'DEP-BAS6-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (27, 6, 'ESC-REGT-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (28, 6, 'ESC-REGT-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (29, 7, 'BIB-IART-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (30, 8, 'ESC-CALC-03', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (31, 8, 'ESC-CALC-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (32, 8, 'ESC-CALC-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (33, 9, 'DEP-REDV-03', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (34, 9, 'DEP-REDV-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (35, 9, 'DEP-REDV-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (36, 10, 'DEP-TUBV-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (37, 10, 'DEP-TUBV-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (38, 11, 'DEP-CONO-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (39, 11, 'DEP-CONO-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (40, 12, 'DEP-PESA-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (41, 12, 'DEP-PESA-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (42, 13, 'ESC-BATA-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (43, 13, 'ESC-BATA-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (46, 15, 'ESC-GEOM-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (47, 15, 'ESC-GEOM-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (48, 16, 'BIB-CALC-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (49, 16, 'BIB-CALC-01', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (50, 17, 'DEP-FUT5-04', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (51, 17, 'DEP-FUT5-03', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (52, 17, 'DEP-FUT5-02', 'Disponible');
INSERT INTO public.ejemplar (id_ejemplar, id_recurso, codigo_inventario, estado_fisico) VALUES (53, 17, 'DEP-FUT5-01', 'Disponible');


--
-- Data for Name: detalle_prestamo; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: estudiante; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: personal_institucional; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: registro_pendiente; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Name: bloqueo_usuario_id_bloqueo_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.bloqueo_usuario_id_bloqueo_seq', 1, false);


--
-- Name: categoria_id_categoria_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.categoria_id_categoria_seq', 4, true);


--
-- Name: detalle_prestamo_id_detalle_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.detalle_prestamo_id_detalle_seq', 1, false);


--
-- Name: ejemplar_id_ejemplar_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ejemplar_id_ejemplar_seq', 53, true);


--
-- Name: incidencia_id_incidencia_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.incidencia_id_incidencia_seq', 1, false);


--
-- Name: prestamo_id_prestamo_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.prestamo_id_prestamo_seq', 1, false);


--
-- Name: recurso_id_recurso_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.recurso_id_recurso_seq', 17, true);


--
-- Name: registro_pendiente_id_pendiente_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.registro_pendiente_id_pendiente_seq', 1, true);


--
-- Name: usuario_id_usuario_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.usuario_id_usuario_seq', 17, true);


--
-- PostgreSQL database dump complete
--

\unrestrict vsUuS2w7D3tsbO09WrK7r6Hw4m6exIwblOkIN4RdKykIdAJxgws8MSja0ZAu6H4

