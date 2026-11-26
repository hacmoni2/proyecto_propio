--
-- PostgreSQL database dump
--

\restrict BGCTG6q4CilMmWhLSVic98Ma0t55bkSTIDbXaXw8GfHXhVcoR4zlrufe06eN5HN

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

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: bloqueo_usuario; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bloqueo_usuario (
    id_bloqueo integer NOT NULL,
    id_usuario integer NOT NULL,
    id_incidencia integer NOT NULL,
    fecha_inicio timestamp without time zone NOT NULL,
    fecha_fin timestamp without time zone,
    activo boolean DEFAULT true
);


--
-- Name: bloqueo_usuario_id_bloqueo_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bloqueo_usuario_id_bloqueo_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: bloqueo_usuario_id_bloqueo_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bloqueo_usuario_id_bloqueo_seq OWNED BY public.bloqueo_usuario.id_bloqueo;


--
-- Name: categoria; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.categoria (
    id_categoria integer NOT NULL,
    nombre character varying(50) NOT NULL,
    descripcion text
);


--
-- Name: categoria_id_categoria_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.categoria_id_categoria_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: categoria_id_categoria_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.categoria_id_categoria_seq OWNED BY public.categoria.id_categoria;


--
-- Name: detalle_prestamo; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.detalle_prestamo (
    id_detalle integer NOT NULL,
    id_prestamo integer NOT NULL,
    id_ejemplar integer NOT NULL,
    observaciones_entrega text,
    observaciones_devolucion text
);


--
-- Name: detalle_prestamo_id_detalle_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.detalle_prestamo_id_detalle_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: detalle_prestamo_id_detalle_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.detalle_prestamo_id_detalle_seq OWNED BY public.detalle_prestamo.id_detalle;


--
-- Name: ejemplar; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ejemplar (
    id_ejemplar integer NOT NULL,
    id_recurso integer NOT NULL,
    codigo_inventario character varying(50) NOT NULL,
    estado_fisico character varying(20) NOT NULL,
    CONSTRAINT ejemplar_estado_fisico_check CHECK (((estado_fisico)::text = ANY ((ARRAY['Disponible'::character varying, 'Reservado'::character varying, 'Prestado'::character varying, 'Dañado'::character varying, 'Mantenimiento'::character varying])::text[])))
);


--
-- Name: ejemplar_id_ejemplar_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ejemplar_id_ejemplar_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ejemplar_id_ejemplar_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ejemplar_id_ejemplar_seq OWNED BY public.ejemplar.id_ejemplar;


--
-- Name: estudiante; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.estudiante (
    boleta character varying(10) NOT NULL,
    id_usuario integer NOT NULL,
    carrera character varying(100),
    semestre integer
);


--
-- Name: incidencia; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.incidencia (
    id_incidencia integer NOT NULL,
    id_prestamo integer NOT NULL,
    id_usuario integer NOT NULL,
    id_administrador integer NOT NULL,
    tipo_incidencia character varying(30) NOT NULL,
    descripcion text,
    fecha_registro timestamp without time zone NOT NULL,
    resuelta boolean DEFAULT false,
    fecha_resolucion timestamp without time zone
);


--
-- Name: incidencia_id_incidencia_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.incidencia_id_incidencia_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: incidencia_id_incidencia_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.incidencia_id_incidencia_seq OWNED BY public.incidencia.id_incidencia;


--
-- Name: personal_institucional; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personal_institucional (
    numero_empleado character varying(10) NOT NULL,
    id_usuario integer NOT NULL,
    departamento character varying(100)
);


--
-- Name: prestamo; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.prestamo (
    id_prestamo integer NOT NULL,
    id_usuario integer NOT NULL,
    fecha_solicitud timestamp without time zone NOT NULL,
    fecha_limite timestamp without time zone NOT NULL,
    fecha_devolucion_real timestamp without time zone,
    estado character varying(20) NOT NULL,
    CONSTRAINT prestamo_estado_check CHECK (((estado)::text = ANY ((ARRAY['En espera'::character varying, 'Activo'::character varying, 'Devuelto'::character varying, 'Vencido'::character varying, 'Rechazado'::character varying])::text[])))
);


--
-- Name: prestamo_id_prestamo_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.prestamo_id_prestamo_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: prestamo_id_prestamo_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.prestamo_id_prestamo_seq OWNED BY public.prestamo.id_prestamo;


--
-- Name: recurso; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.recurso (
    id_recurso integer NOT NULL,
    id_categoria integer NOT NULL,
    titulo character varying(150) NOT NULL,
    descripcion text,
    autor_o_marca character varying(100)
);


--
-- Name: recurso_id_recurso_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.recurso_id_recurso_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: recurso_id_recurso_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.recurso_id_recurso_seq OWNED BY public.recurso.id_recurso;


--
-- Name: registro_pendiente; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.registro_pendiente (
    id_pendiente integer NOT NULL,
    nombre_completo character varying(150) NOT NULL,
    correo character varying(150) NOT NULL,
    boleta character varying(30),
    password_hash text NOT NULL,
    carrera character varying(120),
    semestre character varying(30),
    token character varying(128) NOT NULL,
    expira_en timestamp without time zone NOT NULL,
    creado_en timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    tipo_usuario character varying(20) DEFAULT 'ESTUDIANTE'::character varying NOT NULL,
    numero_empleado character varying(10),
    departamento character varying(100)
);


--
-- Name: registro_pendiente_id_pendiente_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.registro_pendiente_id_pendiente_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: registro_pendiente_id_pendiente_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.registro_pendiente_id_pendiente_seq OWNED BY public.registro_pendiente.id_pendiente;


--
-- Name: usuario; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.usuario (
    id_usuario integer NOT NULL,
    nombre_completo character varying(120) NOT NULL,
    correo character varying(100) NOT NULL,
    password_hash character varying(255) NOT NULL,
    tipo_usuario character varying(20) NOT NULL,
    activo boolean DEFAULT true
);


--
-- Name: usuario_id_usuario_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.usuario_id_usuario_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: usuario_id_usuario_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.usuario_id_usuario_seq OWNED BY public.usuario.id_usuario;


--
-- Name: bloqueo_usuario id_bloqueo; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bloqueo_usuario ALTER COLUMN id_bloqueo SET DEFAULT nextval('public.bloqueo_usuario_id_bloqueo_seq'::regclass);


--
-- Name: categoria id_categoria; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categoria ALTER COLUMN id_categoria SET DEFAULT nextval('public.categoria_id_categoria_seq'::regclass);


--
-- Name: detalle_prestamo id_detalle; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detalle_prestamo ALTER COLUMN id_detalle SET DEFAULT nextval('public.detalle_prestamo_id_detalle_seq'::regclass);


--
-- Name: ejemplar id_ejemplar; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplar ALTER COLUMN id_ejemplar SET DEFAULT nextval('public.ejemplar_id_ejemplar_seq'::regclass);


--
-- Name: incidencia id_incidencia; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencia ALTER COLUMN id_incidencia SET DEFAULT nextval('public.incidencia_id_incidencia_seq'::regclass);


--
-- Name: prestamo id_prestamo; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.prestamo ALTER COLUMN id_prestamo SET DEFAULT nextval('public.prestamo_id_prestamo_seq'::regclass);


--
-- Name: recurso id_recurso; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recurso ALTER COLUMN id_recurso SET DEFAULT nextval('public.recurso_id_recurso_seq'::regclass);


--
-- Name: registro_pendiente id_pendiente; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registro_pendiente ALTER COLUMN id_pendiente SET DEFAULT nextval('public.registro_pendiente_id_pendiente_seq'::regclass);


--
-- Name: usuario id_usuario; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuario ALTER COLUMN id_usuario SET DEFAULT nextval('public.usuario_id_usuario_seq'::regclass);


--
-- Name: bloqueo_usuario bloqueo_usuario_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bloqueo_usuario
    ADD CONSTRAINT bloqueo_usuario_pkey PRIMARY KEY (id_bloqueo);


--
-- Name: categoria categoria_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categoria
    ADD CONSTRAINT categoria_pkey PRIMARY KEY (id_categoria);


--
-- Name: detalle_prestamo detalle_prestamo_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detalle_prestamo
    ADD CONSTRAINT detalle_prestamo_pkey PRIMARY KEY (id_detalle);


--
-- Name: ejemplar ejemplar_codigo_inventario_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplar
    ADD CONSTRAINT ejemplar_codigo_inventario_key UNIQUE (codigo_inventario);


--
-- Name: ejemplar ejemplar_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplar
    ADD CONSTRAINT ejemplar_pkey PRIMARY KEY (id_ejemplar);


--
-- Name: estudiante estudiante_id_usuario_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estudiante
    ADD CONSTRAINT estudiante_id_usuario_key UNIQUE (id_usuario);


--
-- Name: estudiante estudiante_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estudiante
    ADD CONSTRAINT estudiante_pkey PRIMARY KEY (boleta);


--
-- Name: incidencia incidencia_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencia
    ADD CONSTRAINT incidencia_pkey PRIMARY KEY (id_incidencia);


--
-- Name: personal_institucional personal_institucional_id_usuario_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_institucional
    ADD CONSTRAINT personal_institucional_id_usuario_key UNIQUE (id_usuario);


--
-- Name: personal_institucional personal_institucional_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_institucional
    ADD CONSTRAINT personal_institucional_pkey PRIMARY KEY (numero_empleado);


--
-- Name: prestamo prestamo_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.prestamo
    ADD CONSTRAINT prestamo_pkey PRIMARY KEY (id_prestamo);


--
-- Name: recurso recurso_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recurso
    ADD CONSTRAINT recurso_pkey PRIMARY KEY (id_recurso);


--
-- Name: registro_pendiente registro_pendiente_boleta_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registro_pendiente
    ADD CONSTRAINT registro_pendiente_boleta_key UNIQUE (boleta);


--
-- Name: registro_pendiente registro_pendiente_correo_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registro_pendiente
    ADD CONSTRAINT registro_pendiente_correo_key UNIQUE (correo);


--
-- Name: registro_pendiente registro_pendiente_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registro_pendiente
    ADD CONSTRAINT registro_pendiente_pkey PRIMARY KEY (id_pendiente);


--
-- Name: registro_pendiente registro_pendiente_token_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registro_pendiente
    ADD CONSTRAINT registro_pendiente_token_key UNIQUE (token);


--
-- Name: usuario usuario_correo_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuario
    ADD CONSTRAINT usuario_correo_key UNIQUE (correo);


--
-- Name: usuario usuario_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuario
    ADD CONSTRAINT usuario_pkey PRIMARY KEY (id_usuario);


--
-- Name: bloqueo_usuario bloqueo_usuario_id_incidencia_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bloqueo_usuario
    ADD CONSTRAINT bloqueo_usuario_id_incidencia_fkey FOREIGN KEY (id_incidencia) REFERENCES public.incidencia(id_incidencia);


--
-- Name: bloqueo_usuario bloqueo_usuario_id_usuario_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bloqueo_usuario
    ADD CONSTRAINT bloqueo_usuario_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario);


--
-- Name: detalle_prestamo detalle_prestamo_id_ejemplar_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detalle_prestamo
    ADD CONSTRAINT detalle_prestamo_id_ejemplar_fkey FOREIGN KEY (id_ejemplar) REFERENCES public.ejemplar(id_ejemplar);


--
-- Name: detalle_prestamo detalle_prestamo_id_prestamo_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detalle_prestamo
    ADD CONSTRAINT detalle_prestamo_id_prestamo_fkey FOREIGN KEY (id_prestamo) REFERENCES public.prestamo(id_prestamo);


--
-- Name: ejemplar ejemplar_id_recurso_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplar
    ADD CONSTRAINT ejemplar_id_recurso_fkey FOREIGN KEY (id_recurso) REFERENCES public.recurso(id_recurso);


--
-- Name: estudiante estudiante_id_usuario_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estudiante
    ADD CONSTRAINT estudiante_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario) ON DELETE CASCADE;


--
-- Name: incidencia incidencia_id_administrador_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencia
    ADD CONSTRAINT incidencia_id_administrador_fkey FOREIGN KEY (id_administrador) REFERENCES public.usuario(id_usuario);


--
-- Name: incidencia incidencia_id_prestamo_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencia
    ADD CONSTRAINT incidencia_id_prestamo_fkey FOREIGN KEY (id_prestamo) REFERENCES public.prestamo(id_prestamo);


--
-- Name: incidencia incidencia_id_usuario_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencia
    ADD CONSTRAINT incidencia_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario);


--
-- Name: personal_institucional personal_institucional_id_usuario_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_institucional
    ADD CONSTRAINT personal_institucional_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario) ON DELETE CASCADE;


--
-- Name: prestamo prestamo_id_usuario_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.prestamo
    ADD CONSTRAINT prestamo_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario);


--
-- Name: recurso recurso_id_categoria_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recurso
    ADD CONSTRAINT recurso_id_categoria_fkey FOREIGN KEY (id_categoria) REFERENCES public.categoria(id_categoria);


--
-- PostgreSQL database dump complete
--

\unrestrict BGCTG6q4CilMmWhLSVic98Ma0t55bkSTIDbXaXw8GfHXhVcoR4zlrufe06eN5HN

