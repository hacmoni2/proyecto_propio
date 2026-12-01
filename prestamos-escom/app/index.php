<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Préstamos ESCOM | Sistema de gestión</title>

<style>
:root {
    --bg: #0b1120;
    --surface: #111827;
    --card: #1e293b;
    --card2: #0f172a;
    --text: #f8fafc;
    --muted: #94a3b8;
    --primary: #38bdf8;
    --green: #10b981;
    --yellow: #f59e0b;
    --red: #ef4444;
    --border: rgba(148,163,184,.18);
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: system-ui, sans-serif;
    background: var(--bg);
    color: var(--text);
    line-height: 1.55;
}
button, input, select, textarea { font: inherit; }
button { cursor: pointer; }
header {
    position: sticky;
    top: 0;
    z-index: 20;
    background: rgba(15,23,42,.95);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid var(--border);
}
.nav {
    max-width: 1400px;
    margin: auto;
    padding: 14px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}
.brand { font-size: 1.15rem; font-weight: 800; }
.brand span { color: var(--primary); }
.nav-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
main { max-width: 1400px; margin: auto; padding: 25px 20px 60px; }
section.panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 12px 30px rgba(0,0,0,.18);
}
.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
}
h1 { font-size: clamp(1.5rem, 3vw, 2.2rem); }
h2 { font-size: 1.25rem; }
h3 { font-size: 1rem; }
.muted { color: var(--muted); font-size: .88rem; }
.hero {
    padding: 30px;
    background: linear-gradient(120deg,#0c4a6e,#172554 65%,#111827);
    border-radius: 16px;
    margin-bottom: 22px;
    border: 1px solid var(--border);
}
.hero p { color: #dbeafe; margin-top: 8px; }
.grid { display: grid; gap: 15px; }
.grid-2 { grid-template-columns: repeat(2,minmax(0,1fr)); }
.grid-3 { grid-template-columns: repeat(3,minmax(0,1fr)); }
.grid-4 { grid-template-columns: repeat(4,minmax(0,1fr)); }
.card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 17px;
}
.card:hover { border-color: var(--primary); }
.stat { font-size: 1.7rem; font-weight: 800; margin-top: 5px; }
label { display: block; color: var(--muted); font-size: .85rem; margin-bottom: 5px; }
input, select, textarea {
    width: 100%;
    padding: 11px 12px;
    color: var(--text);
    background: var(--card2);
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
}
input:focus, select:focus, textarea:focus { border-color: var(--primary); }
textarea { resize: vertical; min-height: 80px; }
.field { margin-bottom: 13px; }

.password-input {
    position: relative;
}

.password-input input {
    padding-right: 85px;
}

.toggle-password {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: var(--primary);
    font-size: .78rem;
    font-weight: 650;
    padding: 5px 7px;
}
.btn {
    border: 1px solid transparent;
    padding: 9px 14px;
    border-radius: 9px;
    font-weight: 650;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    transition: .15s;
}
.btn:hover { filter: brightness(1.12); transform: translateY(-1px); }
.btn:disabled { opacity: .5; cursor: not-allowed; transform: none; }
.primary { background: var(--primary); color: #082f49; }
.success { background: var(--green); color: #052e16; }
.warning { background: var(--yellow); color: #451a03; }
.danger { background: var(--red); color: white; }
.ghost { background: var(--card); color: var(--text); border-color: var(--border); }
.small { padding: 6px 9px; font-size: .8rem; }
.full { width: 100%; }
.tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
.tab.active { border-color: var(--primary); color: var(--primary); background: rgba(56,189,248,.12); }
.table-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: 11px; }
table { width: 100%; min-width: 700px; border-collapse: collapse; font-size: .87rem; }
th,td { padding: 11px 12px; text-align: left; border-bottom: 1px solid var(--border); }
th { background: var(--card2); color: var(--muted); text-transform: uppercase; font-size: .75rem; }
tr:last-child td { border-bottom: none; }
.badge { display: inline-block; padding: 4px 9px; border-radius: 20px; font-size: .75rem; font-weight: 750; }
.wait { background: #78350f66; color: #fcd34d; }
.ok { background: #065f4666; color: #6ee7b7; }
.err { background: #7f1d1d66; color: #fca5a5; }
.info { background: #07598566; color: #7dd3fc; }
.hidden { display: none !important; }
.catalog-card { display: flex; flex-direction: column; gap: 12px; }
.catalog-card p { color: var(--muted); font-size: .86rem; }
.item {
    padding: 15px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 10px;
}
.modal {
    position: fixed;
    inset: 0;
    z-index: 40;
    background: rgba(2,6,23,.82);
    display: none;
    justify-content: center;
    align-items: center;
    padding: 15px;
}
.modal.open { display: flex; }
.modal-content {
    width: 100%;
    max-width: 750px;
    max-height: 90vh;
    overflow-y: auto;
    padding: 22px;
    border-radius: 16px;
    background: var(--surface);
    border: 1px solid var(--border);
}
.toast {
    position: fixed;
    z-index: 60;
    bottom: 20px;
    right: 20px;
    max-width: min(420px,calc(100% - 40px));
    padding: 14px 18px;
    border-radius: 10px;
    display: none;
    box-shadow: 0 10px 30px #0008;
}
.toast.show { display: block; }
.toast.good { background: #064e3b; border: 1px solid var(--green); }
.toast.bad { background: #7f1d1d; border: 1px solid var(--red); }
.empty { text-align: center; padding: 25px; color: var(--muted); }
.actions { display: flex; gap: 7px; flex-wrap: wrap; }

@media(max-width:850px) {
    .grid-4 { grid-template-columns: repeat(2,minmax(0,1fr)); }
    .grid-3 { grid-template-columns: repeat(2,minmax(0,1fr)); }
}
@media(max-width:600px) {
    main { padding: 15px 10px 40px; }
    section.panel { padding: 15px; }
    .grid-2,.grid-3,.grid-4 { grid-template-columns: 1fr; }
    .hero { padding: 20px; }
    .nav { padding: 12px; }
    .nav-actions { width: 100%; }
    .nav-actions button { flex: 1; }
}
</style>
</head>

<body>

<header>
    <div class="nav">
        <div class="brand">ESCOM <span>· PRÉSTAMOS</span></div>
        <div class="nav-actions">
            <span id="sesionLabel" class="muted">Consultando sesión...</span>
            <button class="btn ghost small" onclick="irA('catalogo')">Catálogo</button>
            <button class="btn ghost small" id="btnAcceso" onclick="irA('acceso')">Acceso</button>
            <button class="btn danger small hidden" id="btnLogout" onclick="cerrarSesion()">Salir</button>
        </div>
    </div>
</header>

<main>

<div class="hero">
    <h1>Sistema de Préstamos ESCOM</h1>
    <p>Consulta, solicita y administra el préstamo de material deportivo y recursos del campus.</p>
</div>

<!-- ACCESO -->
<section class="panel" id="acceso">
    <div class="panel-header">
        <div>
            <h2>Acceso al sistema</h2>
            <p class="muted">Inicia sesión o registra una cuenta de estudiante.</p>
        </div>
    </div>

    <div class="tabs">
        <button class="btn ghost tab active" id="tabLogin" onclick="cambiarTab('login')">Iniciar sesión</button>
        <button class="btn ghost tab" id="tabRegistro" onclick="cambiarTab('registro')">Crear cuenta</button>
    </div>

    <form id="formLogin">
        <div class="grid grid-2">
            <div class="field">
                <label>Correo electrónico</label>
                <input name="identificador" required autocomplete="username">
            </div>
            <div class="field">
                <label>Contraseña</label>
                <div class="password-input">
                    <input name="password" type="password" required autocomplete="current-password">
                    <button class="toggle-password" type="button"
                            onclick="alternarPassword(this)"
                            aria-label="Mostrar contraseña">Mostrar</button>
                </div>
            </div>
        </div>
        <button class="btn primary" type="submit">Entrar</button>
        <p style="text-align:center; margin-top:12px">
            <a href="#" onclick="mostrarRecuperacion(); return false;">
                ¿Olvidaste tu contraseña?
            </a>
        </p>
    </form>

    <form id="formRegistro" class="hidden">
        <div class="grid grid-2">
            <div class="field">
                <label>Nombre completo</label>
                <input name="nombre_completo" required maxlength="120">
            </div>
            <div class="field">
                <label>Correo electrónico</label>
                <input name="correo" type="email" required maxlength="100">
            </div>
            <div class="field">
                <label>Boleta</label>
                <input name="boleta" required maxlength="10">
            </div>
            <div class="field">
                <label>Carrera</label>
                <input name="carrera" required maxlength="100">
            </div>
            <div class="field">
                <label>Semestre</label>
                <input name="semestre" type="number" min="1" max="12" value="1" required>
            </div>
            <div class="field">
                <label>Contraseña</label>
                <div class="password-input">
                    <input name="password" type="password" minlength="8" required autocomplete="new-password">
                    <button class="toggle-password" type="button"
                            onclick="alternarPassword(this)"
                            aria-label="Mostrar contraseña">Mostrar</button>
                </div>
            </div>
        </div>
        <button class="btn success" type="submit">Enviar verificación</button>
        <p class="muted" style="margin-top:10px">El enlace de verificación se enviará al correo registrado.</p>
    </form>

    <form id="formRecuperacion" class="hidden">
        <h3>Recuperar contraseña</h3>
        <p class="muted">Escribe el correo electrónico asociado a tu cuenta.</p>

        <div class="field">
            <label>Correo electrónico</label>
            <input name="correo" type="email" required maxlength="100">
        </div>

        <button class="btn primary" type="submit">Enviar enlace</button>
        <button class="btn ghost" type="button" onclick="volverLogin()">Volver</button>
    </form>

    <form id="formNuevaPassword" class="hidden">
        <h3>Crear nueva contraseña</h3>

        <div class="field">
            <label>Nueva contraseña</label>
            <div class="password-input">
                <input name="password" type="password" minlength="8" required autocomplete="new-password">
                <button class="toggle-password" type="button"
                        onclick="alternarPassword(this)"
                        aria-label="Mostrar contraseña">Mostrar</button>
            </div>
        </div>

        <div class="field">
            <label>Confirmar contraseña</label>
            <div class="password-input">
                <input name="confirmar_password" type="password" minlength="8" required autocomplete="new-password">
                <button class="toggle-password" type="button"
                        onclick="alternarPassword(this)"
                        aria-label="Mostrar contraseña">Mostrar</button>
            </div>
        </div>

        <button class="btn primary" type="submit">Guardar contraseña</button>
        <button class="btn ghost" type="button" onclick="volverLogin()">Volver al inicio</button>
    </form>

</section>

<!-- RESUMEN -->
<section class="panel hidden" id="resumen">
    <div class="panel-header">
        <div>
            <h2 id="bienvenida">Bienvenido</h2>
            <p class="muted" id="rolDescripcion"></p>
        </div>
    </div>
    <div class="grid grid-3">
        <div class="card">
            <p class="muted">Recursos registrados</p>
            <div class="stat" id="statRecursos">0</div>
        </div>
        <div class="card">
            <p class="muted">Ejemplares disponibles</p>
            <div class="stat" id="statDisponibles">0</div>
        </div>
        <div class="card">
            <p class="muted" id="labelStatPrestamos">Mis préstamos</p>
            <div class="stat" id="statPrestamos">0</div>
        </div>
    </div>
</section>

<!-- CATÁLOGO -->
<section class="panel" id="catalogo">
    <div class="panel-header">
        <div>
            <h2>Catálogo de recursos</h2>
            <p class="muted">Selecciona una categoría para consultar los materiales.</p>
        </div>
        <button class="btn ghost small" onclick="cargarEstado()">Actualizar</button>
    </div>
    <div class="grid grid-3" id="categorias">
        <p class="empty">Inicia sesión para consultar el catálogo.</p>
    </div>
</section>

<!-- MIS PRÉSTAMOS -->
<section class="panel hidden" id="misPrestamos">
    <div class="panel-header">
        <div>
            <h2>Mis solicitudes y préstamos</h2>
            <p class="muted">Historial de solicitudes y estado de los materiales.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Material</th><th>Código</th>
                    <th>Estado</th><th>Solicitud</th><th>Fecha límite</th>
                </tr>
            </thead>
            <tbody id="tablaMisPrestamos"></tbody>
        </table>
    </div>
</section>

<!-- PANEL DEL PERSONAL Y ADMINISTRADOR -->
<div id="panelAdmin" class="hidden">

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Solicitudes pendientes</h2>
                <p class="muted">Autoriza o rechaza las solicitudes de los estudiantes.</p>
            </div>
            <select id="horasAprobacion" style="max-width:180px">
                <option value="1">1 hora</option>
                <option value="2" selected>2 horas</option>
                <option value="3">3 horas</option>
                <option value="4">4 horas</option>
                <option value="6">6 horas</option>
                <option value="12">12 horas</option>
            </select>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Estudiante</th><th>Boleta</th>
                        <th>Material</th><th>Fecha</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaSolicitudes"></tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Control de préstamos</h2>
                <p class="muted">Consulta préstamos activos y registra devoluciones.</p>
            </div>
        </div>
        <div class="grid grid-3" style="margin-bottom: 16px;">
            <div class="field">
                <label for="filtroPrestamoDesde">Fecha inicial</label>
                <input type="date" id="filtroPrestamoDesde">
            </div>

            <div class="field">
                <label for="filtroPrestamoHasta">Fecha final</label>
                <input type="date" id="filtroPrestamoHasta">
            </div>

            <div class="field">
                <label for="filtroPrestamoEstado">Estado</label>
                <select id="filtroPrestamoEstado">
                    <option value="">Todos los estados</option>
                    <option value="Activo">Activos</option>
                    <option value="Devuelto">Devueltos</option>
                    <option value="Rechazado">Rechazados</option>
                </select>
            </div>
        </div>

        <div style="display: flex; gap: 10px; margin-bottom: 16px;">
            <button class="btn primary" type="button" id="btnFiltrarPrestamos">
                Filtrar
            </button>
            <button class="btn secondary" type="button" id="btnLimpiarFiltroPrestamos">
                Limpiar filtros
            </button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Usuario</th><th>Boleta</th>
                        <th>Material</th><th>Estado</th><th>Límite</th><th>Acción</th>
                    </tr>
                </thead>
                <tbody id="tablaPrestamosAdmin"></tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Préstamo directo en ventanilla</h2>
                <p class="muted">Registra un préstamo realizado directamente por personal.</p>
            </div>
        </div>
        <form id="formPrestar">
            <div class="grid grid-3">
                <div class="field">
                    <label>Boleta o correo del estudiante</label>
                    <input name="identificador" required>
                </div>
                <div class="field">
                    <label>ID del ejemplar</label>
                    <input name="id_ejemplar" type="number" min="1" required>
                </div>
                <div class="field">
                    <label>Horas de préstamo</label>
                    <input name="horas_uso" type="number" min="1" max="168" value="2" required>
                </div>
            </div>
            <button class="btn primary" type="submit">Registrar préstamo</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Incidencias y sanciones</h2>
                <p class="muted">Registra incidencias asociadas a un préstamo activo.</p>
            </div>
        </div>
        <form id="formSancionar">
            <div class="grid grid-2">
                <div class="field">
                    <label>ID del préstamo</label>
                    <input name="id_prestamo" type="number" min="1" required>
                </div>
                <div class="field">
                    <label>Tipo de incidencia</label>
                    <select name="tipo_incidencia">
                        <option value="Retraso">Retraso</option>
                        <option value="No devolución">No devolución</option>
                        <option value="Daño">Daño del material</option>
                        <option value="Pérdida">Pérdida del material</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
            </div>
            <div class="field">
                <label>Descripción</label>
                <textarea name="descripcion" required placeholder="Describe el motivo de la incidencia..."></textarea>
            </div>
            <button class="btn danger" type="submit">Registrar sanción y bloquear cuenta</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Bloqueos registrados</h2>
                <p class="muted">Consulta las incidencias y gestiona los desbloqueos.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Estudiante</th><th>Boleta</th>
                        <th>Incidencia</th><th>Fecha</th><th>Estado</th><th>Acción</th>
                    </tr>
                </thead>
                <tbody id="tablaBloqueos"></tbody>
            </table>
        </div>
    </section>

    <!-- SOLO ADMINISTRADOR -->
    <section class="panel hidden" id="panelUsuarios">
        <div class="panel-header">
            <div>
                <h2>Usuarios registrados</h2>
                <p class="muted">Consulta, registra y exporta el listado de usuarios.</p>
            </div>
            <div class="actions">
                <button class="btn success small" onclick="exportarExcel()">Exportar Excel</button>
                <button class="btn primary small" onclick="exportarPDF()">Imprimir / PDF</button>
            </div>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <h3 style="margin-bottom:5px;">Registrar personal</h3>
            <p class="muted" style="margin-bottom:18px;">
                Crea una cuenta institucional para el personal de ESCOM.
            </p>

            <form id="formRegistrarPersonal">
                <div class="grid grid-2">
                    <div class="field">
                        <label>Nombre completo</label>
                        <input type="text" name="nombre_completo" maxlength="120"
                               required placeholder="Nombre del empleado">
                    </div>

                    <div class="field">
                        <label>Correo institucional</label>
                        <input type="email" name="correo" maxlength="100"
                               required placeholder="empleado@ipn.mx">
                    </div>

                    <div class="field">
                        <label>Número de empleado</label>
                        <input type="text" name="numero_empleado" maxlength="10"
                               required placeholder="Número de empleado">
                    </div>

                    <div class="field">
                    </div>

                    <div class="field">
                        <label>Contraseña inicial</label>
                        <input type="password" name="password" minlength="8"
                               required autocomplete="new-password"
                               placeholder="Mínimo 8 caracteres">
                    </div>
                </div>

                <button class="btn success" type="submit">
                    Registrar personal
                </button>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Nombre</th><th>Rol</th>
                        <th>Boleta / Empleado</th><th>Correo</th><th>Estado</th>
                    </tr>
                </thead>
                <tbody id="tablaUsuarios"></tbody>
            </table>
        </div>
    </section>

</div>
</main>

<!-- MODAL CATÁLOGO -->
<div class="modal" id="modalCatalogo" onclick="cerrarModalFondo(event)">
    <div class="modal-content">
        <div class="panel-header">
            <div>
                <h2 id="modalTitulo">Materiales</h2>
                <p class="muted" id="modalDescripcion"></p>
            </div>
            <button class="btn ghost small" onclick="cerrarModal()">Cerrar</button>
        </div>

        <div class="field">
            <label>Duración solicitada</label>
            <select id="horasSolicitud">
                <option value="1">1 hora</option>
                <option value="2" selected>2 horas</option>
                <option value="3">3 horas</option>
                <option value="4">4 horas</option>
                <option value="5">5 horas</option>
                <option value="6">6 horas</option>
                <option value="12">12 horas</option>
            </select>
        </div>
        <div id="modalMateriales"></div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
'use strict';

const API = '/api/';

let sesion = null;

let estadoDB = {
    categorias: [],
    recursos: [],
    ejemplares: [],
    usuarios: [],
    prestamos: [],
    bloqueos: []
};

let categoriaActual = null;

const $ = id => document.getElementById(id);

function escapar(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, caracter => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[caracter]);
}

function mostrarToast(mensaje, tipo = 'good') {
    const toast = $('toast');
    toast.textContent = mensaje;
    toast.className = `toast show ${tipo}`;

    clearTimeout(window.toastTimer);

    window.toastTimer = setTimeout(() => {
        toast.className = 'toast';
    }, 4500);
}

function irA(id) {
    $(id)?.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

/*
 * FUNCIÓN API CORREGIDA
 *
 * Lee primero la respuesta como texto para poder identificar
 * errores PHP, HTML, redirecciones y respuestas que no sean JSON.
 */
async function api(ruta, opciones = {}) {
    let respuesta;

    try {
        respuesta = await fetch(API + ruta, {
            credentials: 'same-origin',
            ...opciones
        });
    } catch (error) {
        console.error('Error de conexión:', error);

        throw new Error(
            'No fue posible conectar con el servidor. Comprueba que el contenedor web esté activo.'
        );
    }

    const contenido = await respuesta.text();

    let datos;

    try {
        datos = JSON.parse(contenido);
    } catch (error) {
        console.error('Respuesta no válida del servidor:', {
            ruta: ruta,
            estado: respuesta.status,
            tipo: respuesta.headers.get('content-type'),
            contenido: contenido.slice(0, 2000)
        });

        throw new Error(
            `La petición ${ruta} devolvió una respuesta que no es JSON. Revisa la consola del navegador.`
        );
    }

    if (!respuesta.ok || datos.ok === false) {
        if (respuesta.status === 401) {
            sesion = null;
            aplicarSesion();
        }

        throw new Error(
            datos.error || `Error del servidor (${respuesta.status}).`
        );
    }

    return datos;
}

function opcionesJSON(datos) {
    return {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify(datos)
    };
}

function cambiarTab(tab) {
    const login = tab === 'login';

    $('formLogin').classList.toggle('hidden', !login);
    $('formRegistro').classList.toggle('hidden', login);

    $('tabLogin').classList.toggle('active', login);
    $('tabRegistro').classList.toggle('active', !login);
}


// RECUPERACION_PASSWORD_JS

// El token se conserva temporalmente en memoria.
let tokenRecuperacion = null;

function mostrarRecuperacion() {
    $('formLogin').classList.add('hidden');
    $('formRegistro').classList.add('hidden');
    $('formNuevaPassword').classList.add('hidden');
    $('formRecuperacion').classList.remove('hidden');
    document.querySelector('.tabs').classList.add('hidden');
}

function volverLogin() {
    tokenRecuperacion = null;

    $('formRecuperacion').classList.add('hidden');
    $('formNuevaPassword').classList.add('hidden');
    $('formLogin').classList.remove('hidden');
    $('formRegistro').classList.add('hidden');
    document.querySelector('.tabs').classList.remove('hidden');
    cambiarTab('login');

    $('formRecuperacion').reset();
    $('formNuevaPassword').reset();

    window.history.replaceState({}, document.title, window.location.pathname);
}

$('formRecuperacion').addEventListener('submit', async event => {
    event.preventDefault();

    const boton = event.submitter;
    if (boton) boton.disabled = true;

    const datos = Object.fromEntries(new FormData(event.target));

    try {
        const resultado = await api(
            'solicitar_recuperacion.php',
            opcionesJSON(datos)
        );

        mostrarToast(
            resultado.mensaje || 'Si el correo está registrado, recibirás un enlace.'
        );

        event.target.reset();
    } catch (error) {
        mostrarToast(error.message, 'bad');
    } finally {
        if (boton) boton.disabled = false;
    }
});

$('formNuevaPassword').addEventListener('submit', async event => {
    event.preventDefault();

    const boton = event.submitter;
    if (boton) boton.disabled = true;

    const datos = Object.fromEntries(new FormData(event.target));

    try {
        const token = tokenRecuperacion;

        if (!token || !/^[a-f0-9]{64}$/i.test(token)) {
            throw new Error('El enlace de recuperación no es válido.');
        }

        if (datos.password !== datos.confirmar_password) {
            throw new Error('Las contraseñas no coinciden.');
        }

        const resultado = await api(
            'restablecer_password.php',
            opcionesJSON({
                token: token,
                password: datos.password
            })
        );

        volverLogin();
        mostrarToast(resultado.mensaje || 'Contraseña actualizada correctamente.');

    } catch (error) {
        mostrarToast(error.message, 'bad');
    } finally {
        if (boton) boton.disabled = false;
    }
});

// Validar el enlace antes de mostrar el formulario.
const tokenInicial = new URLSearchParams(window.location.search).get('token');

if (tokenInicial) {
    // Retirar el token de la barra de direcciones inmediatamente.
    window.history.replaceState({}, document.title, window.location.pathname);

    // Ocultar los formularios mientras se valida.
    $('formLogin').classList.add('hidden');
    $('formRegistro').classList.add('hidden');
    $('formRecuperacion').classList.add('hidden');
    $('formNuevaPassword').classList.add('hidden');
    document.querySelector('.tabs').classList.add('hidden');

    (async () => {
        try {
            if (!/^[a-f0-9]{64}$/i.test(tokenInicial)) {
                throw new Error('El enlace no es válido o ha caducado. Solicita uno nuevo.');
            }

            const resultado = await api(
                'validar_token.php',
                opcionesJSON({ token: tokenInicial })
            );

            if (!resultado.valido) {
                throw new Error('El enlace no es válido o ha caducado. Solicita uno nuevo.');
            }

            // Conservar el token solamente después de validarlo.
            tokenRecuperacion = tokenInicial;

            $('formNuevaPassword').classList.remove('hidden');

        } catch (error) {
            tokenRecuperacion = null;
            volverLogin();
            mostrarToast(error.message, 'bad');
        }
    })();
}

function alternarPassword(boton) {
    const input = boton.parentElement.querySelector('input');
    const mostrar = input.type === 'password';

    input.type = mostrar ? 'text' : 'password';
    boton.textContent = mostrar ? 'Ocultar' : 'Mostrar';
    boton.setAttribute(
        'aria-label',
        mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña'
    );
}

function esPersonal() {
    return Boolean(sesion) && [
        'ADMINISTRADOR',
        'PERSONAL'
    ].includes(String(sesion.tipo_usuario || '').toUpperCase());
}

function esAdministrador() {
    return Boolean(sesion) &&
        String(sesion.tipo_usuario || '').toUpperCase() === 'ADMINISTRADOR';
}

function esEstudiante() {
    return Boolean(sesion) &&
        String(sesion.tipo_usuario || '').toUpperCase() === 'ESTUDIANTE';
}

function aplicarSesion() {
    const label = $('sesionLabel');
    const autenticado = Boolean(sesion);

    $('btnLogout').classList.toggle('hidden', !autenticado);
    $('btnAcceso').classList.toggle('hidden', autenticado);
    $('acceso').classList.toggle('hidden', autenticado);

    $('resumen').classList.toggle('hidden', !autenticado);
    $('misPrestamos').classList.toggle('hidden', !esEstudiante());
    $('panelAdmin').classList.toggle('hidden', !esPersonal());
    $('panelUsuarios').classList.toggle('hidden', !esAdministrador());

    if (!autenticado) {
        label.textContent = 'Sin sesión activa';

        $('bienvenida').textContent = 'Bienvenido';
        $('rolDescripcion').textContent = '';

        $('categorias').innerHTML =
            '<p class="empty">Inicia sesión para consultar el catálogo.</p>';

        $('tablaMisPrestamos').innerHTML = '';
        $('tablaSolicitudes').innerHTML = '';
        $('tablaPrestamosAdmin').innerHTML = '';
        $('tablaBloqueos').innerHTML = '';
        $('tablaUsuarios').innerHTML = '';

        $('statRecursos').textContent = '0';
        $('statDisponibles').textContent = '0';
        $('statPrestamos').textContent = '0';

        return;
    }

    label.textContent =
        `${sesion.nombre_completo} · ${sesion.tipo_usuario}`;

    $('bienvenida').textContent =
        `Bienvenido, ${sesion.nombre_completo}`;

    if (esAdministrador()) {
        $('rolDescripcion').textContent =
            'Panel de administración general del sistema.';
    } else if (esPersonal()) {
        $('rolDescripcion').textContent =
            'Panel de gestión de préstamos y recursos.';
    } else {
        $('rolDescripcion').textContent =
            'Consulta el catálogo y tus solicitudes personales.';
    }

    $('labelStatPrestamos').textContent = esEstudiante()
        ? 'Mis préstamos'
        : 'Préstamos registrados';

    cargarEstado().catch(error => {
        mostrarToast(error.message, 'bad');
    });
}

async function recuperarSesion() {
    try {
        const datos = await api('login.php?me=1');
        sesion = datos.sesion || null;
    } catch (error) {
        console.warn('No se pudo recuperar la sesión:', error.message);
        sesion = null;
    }

    aplicarSesion();
}

// =====================================================
// INICIAR SESIÓN
// =====================================================

$('formLogin').addEventListener('submit', async event => {
    event.preventDefault();

    const boton = event.submitter;
    if (boton) boton.disabled = true;

    const datos = Object.fromEntries(
        new FormData(event.target)
    );

    try {
        const resultado = await api(
            'login.php',
            opcionesJSON(datos)
        );

        if (!resultado.sesion) {
            throw new Error('El servidor no devolvió los datos de la sesión.');
        }

        sesion = resultado.sesion;

        event.target.reset();

        mostrarToast(
            resultado.mensaje || 'Sesión iniciada.'
        );

        aplicarSesion();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    } finally {
        if (boton) boton.disabled = false;
    }
});

// =====================================================
// REGISTRO DE ESTUDIANTES
// =====================================================

$('formRegistro').addEventListener('submit', async event => {
    event.preventDefault();

    const boton = event.submitter;
    if (boton) boton.disabled = true;

    const datos = Object.fromEntries(
        new FormData(event.target)
    );

    datos.tipo_usuario = 'ESTUDIANTE';

    try {
        const resultado = await api(
            'registrar.php',
            opcionesJSON(datos)
        );

        mostrarToast(
            resultado.mensaje || 'Revisa tu correo.'
        );

        event.target.reset();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    } finally {
        if (boton) boton.disabled = false;
    }
});

// =====================================================
// CERRAR SESIÓN
// =====================================================

async function cerrarSesion() {
    if (!confirm('¿Deseas cerrar tu sesión?')) return;

    try {
        await api(
            'login.php',
            opcionesJSON({ logout: true })
        );

        sesion = null;

        estadoDB = {
            categorias: [],
            recursos: [],
            ejemplares: [],
            usuarios: [],
            prestamos: [],
            bloqueos: []
        };

        cerrarModal();

        mostrarToast('Sesión cerrada.');

        aplicarSesion();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    }
}

// =====================================================
// CONSULTAR INFORMACIÓN
// =====================================================

async function cargarEstado() {
    if (!sesion) return;

    const datos = await api('estado.php');

    estadoDB = {
        categorias: Array.isArray(datos.categorias) ? datos.categorias : [],
        recursos: Array.isArray(datos.recursos) ? datos.recursos : [],
        ejemplares: Array.isArray(datos.ejemplares) ? datos.ejemplares : [],
        usuarios: Array.isArray(datos.usuarios) ? datos.usuarios : [],
        prestamos: Array.isArray(datos.prestamos) ? datos.prestamos : [],
        bloqueos: Array.isArray(datos.bloqueos) ? datos.bloqueos : []
    };

    renderTodo();
}

function renderTodo() {
    renderResumen();
    renderCategorias();

    if (esEstudiante()) {
        renderMisPrestamos();
    }

    if (esPersonal()) {
        renderSolicitudes();
        renderPrestamosAdmin();
        renderBloqueos();
    }

    if (esAdministrador()) {
        renderUsuarios();
    }
}

function renderResumen() {
    $('statRecursos').textContent =
        estadoDB.recursos.length;

    $('statDisponibles').textContent =
        estadoDB.recursos.reduce(
            (total, recurso) =>
                total + Number(recurso.disponibles || 0),
            0
        );

    $('statPrestamos').textContent =
        estadoDB.prestamos.length;
}

// =====================================================
// CATEGORÍAS
// =====================================================

function renderCategorias() {
    const contenedor = $('categorias');
    contenedor.innerHTML = '';

    if (!estadoDB.categorias.length) {
        contenedor.innerHTML =
            '<p class="empty">No hay categorías disponibles.</p>';

        return;
    }

    estadoDB.categorias.forEach(cat => {
        const recursos = estadoDB.recursos.filter(
            r => Number(r.id_categoria) === Number(cat.id_categoria)
        );

        const disponibles = recursos.reduce(
            (suma, r) =>
                suma + Number(r.disponibles || 0),
            0
        );

        const total = recursos.reduce(
            (suma, r) =>
                suma + Number(r.total_ejemplares || 0),
            0
        );

        const tarjeta = document.createElement('article');
        tarjeta.className = 'card catalog-card';

        tarjeta.innerHTML = `
            <div>
                <h3>${escapar(cat.nombre)}</h3>
                <p>${escapar(cat.descripcion || 'Sin descripción')}</p>
            </div>

            <span class="badge info">
                ${disponibles} de ${total} disponibles
            </span>

            <button class="btn primary" type="button">
                Consultar materiales
            </button>
        `;

        tarjeta.querySelector('button').addEventListener(
            'click',
            () => abrirModal(cat.id_categoria)
        );

        contenedor.appendChild(tarjeta);
    });
}

// =====================================================
// MODAL DE MATERIALES
// =====================================================

function abrirModal(idCategoria) {
    if (!sesion) {
        mostrarToast(
            'Inicia sesión para consultar los materiales.',
            'bad'
        );

        irA('acceso');
        return;
    }

    categoriaActual = idCategoria;

    const categoria = estadoDB.categorias.find(
        c => Number(c.id_categoria) === Number(idCategoria)
    );

    $('modalTitulo').textContent =
        categoria?.nombre || 'Materiales';

    $('modalDescripcion').textContent =
        categoria?.descripcion || '';

    renderMaterialesModal();

    $('modalCatalogo').classList.add('open');
}

function renderMaterialesModal() {
    const contenedor = $('modalMateriales');
    contenedor.innerHTML = '';

    const recursos = estadoDB.recursos.filter(
        r => Number(r.id_categoria) === Number(categoriaActual)
    );

    if (!recursos.length) {
        contenedor.innerHTML =
            '<p class="empty">No hay recursos en esta categoría.</p>';

        return;
    }

    recursos.forEach(recurso => {
        const disponibles = Number(recurso.disponibles || 0);

        const item = document.createElement('div');
        item.className = 'item';

        item.innerHTML = `
            <div>
                <strong>${escapar(recurso.titulo)}</strong>

                <p class="muted">
                    ${escapar(recurso.descripcion || '')}
                </p>

                <p class="muted">
                    ${escapar(recurso.autor_o_marca || '')}
                </p>

                <span class="badge ${disponibles ? 'ok' : 'err'}">
                    ${disponibles} disponibles de
                    ${Number(recurso.total_ejemplares || 0)}
                </span>
            </div>

            <button class="btn primary" ${disponibles ? '' : 'disabled'}>
                Solicitar
            </button>
        `;

        if (disponibles && esEstudiante()) {
            item.querySelector('button').addEventListener(
                'click',
                () => solicitarRecurso(recurso.id_recurso)
            );
        } else if (!disponibles) {
            item.querySelector('button').textContent = 'Agotado';
        } else {
            item.querySelector('button').textContent =
                'Solo estudiantes';

            item.querySelector('button').disabled = true;
        }

        contenedor.appendChild(item);
    });
}

function cerrarModal() {
    $('modalCatalogo').classList.remove('open');
    categoriaActual = null;
}

function cerrarModalFondo(event) {
    if (event.target.id === 'modalCatalogo') {
        cerrarModal();
    }
}

// =====================================================
// SOLICITAR MATERIAL
// =====================================================

async function solicitarRecurso(idRecurso) {
    if (!esEstudiante()) {
        mostrarToast(
            'Solo los estudiantes pueden solicitar material.',
            'bad'
        );

        return;
    }

    const horas = Number($('horasSolicitud').value);

    if (!Number.isInteger(horas) || horas < 1) {
        mostrarToast('Selecciona una duración válida.', 'bad');
        return;
    }

    if (!confirm('¿Deseas enviar esta solicitud de préstamo?')) {
        return;
    }

    try {
        const resultado = await api(
            'solicitar.php',
            opcionesJSON({
                id_recurso: Number(idRecurso),
                horas_uso: horas
            })
        );

        mostrarToast(
            resultado.mensaje || 'Solicitud enviada.'
        );

        cerrarModal();

        await cargarEstado();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    }
}

// =====================================================
// ESTADOS DE PRÉSTAMOS
// =====================================================

function badgeEstado(estado) {
    const clases = {
        'En espera': 'wait',
        'Activo': 'ok',
        'Devuelto': 'info',
        'Rechazado': 'err'
    };

    return `
        <span class="badge ${clases[estado] || 'info'}">
            ${escapar(estado)}
        </span>
    `;
}

// =====================================================
// FORMATO DE FECHAS Y HORAS
// =====================================================

function formatearFechaLocal(valor) {
    if (!valor) return '—';

    // PostgreSQL entrega timestamps sin zona horaria.
    // Se interpretan como UTC y se convierten a la zona de la laptop.
    let fechaTexto = String(valor).trim().replace(' ', 'T');

    if (!/(Z|[+-]\d{2}:\d{2})$/i.test(fechaTexto)) {
        fechaTexto += 'Z';
    }

    const fecha = new Date(fechaTexto);

    if (Number.isNaN(fecha.getTime())) {
        return String(valor);
    }

    return new Intl.DateTimeFormat('es-MX', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23'
    }).format(fecha) + ' h';
}

// =====================================================
// MIS PRÉSTAMOS DEL ESTUDIANTE
// =====================================================

function renderMisPrestamos() {
    const tbody = $('tablaMisPrestamos');
    tbody.innerHTML = '';

    if (!estadoDB.prestamos.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="empty">
                    No tienes préstamos registrados.
                </td>
            </tr>
        `;

        return;
    }

    estadoDB.prestamos.forEach(p => {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>#${Number(p.id_prestamo)}</td>
            <td>${escapar(p.titulo || 'Sin material')}</td>
            <td>${escapar(p.codigo_inventario || '—')}</td>
            <td>${badgeEstado(p.estado)}</td>
            <td>${escapar(formatearFechaLocal(p.fecha_solicitud))}</td>
            <td>${escapar(formatearFechaLocal(p.fecha_limite))}</td>
        `;

        tbody.appendChild(tr);
    });
}

// =====================================================
// SOLICITUDES PARA PERSONAL
// =====================================================

function renderSolicitudes() {
    const tbody = $('tablaSolicitudes');
    tbody.innerHTML = '';

    const solicitudes = estadoDB.prestamos.filter(
        p => p.estado === 'En espera'
    );

    if (!solicitudes.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="empty">
                    No hay solicitudes pendientes.
                </td>
            </tr>
        `;

        return;
    }

    solicitudes.forEach(p => {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>#${Number(p.id_prestamo)}</td>
            <td>${escapar(p.nombre_completo)}</td>
            <td>${escapar(p.boleta || '—')}</td>
            <td>
                ${escapar(p.titulo || '—')}
                (${escapar(p.codigo_inventario || '—')})
            </td>
            <td>${escapar(formatearFechaLocal(p.fecha_solicitud))}</td>
            <td class="actions">
                <button class="btn success small" data-action="aceptar">
                    Aceptar
                </button>

                <button class="btn danger small" data-action="rechazar">
                    Rechazar
                </button>
            </td>
        `;

        tr.querySelector('[data-action="aceptar"]')
            .addEventListener('click', () => {
                resolverSolicitud(p.id_prestamo, 'aceptar');
            });

        tr.querySelector('[data-action="rechazar"]')
            .addEventListener('click', () => {
                resolverSolicitud(p.id_prestamo, 'rechazar');
            });

        tbody.appendChild(tr);
    });
}

async function resolverSolicitud(id, accion) {
    const mensaje = accion === 'aceptar'
        ? '¿Confirmas la aprobación del préstamo?'
        : accion === 'rechazar'
            ? '¿Confirmas el rechazo de la solicitud?'
            : '¿Confirmas que recibiste el material y deseas registrar su devolución?';

    if (!confirm(mensaje)) return;

    const datos = {
        id_prestamo: Number(id),
        accion,
        horas_uso: Number($('horasAprobacion').value)
    };

    try {
        const resultado = await api(
            'aprobar_solicitud.php',
            opcionesJSON(datos)
        );

        mostrarToast(
            resultado.mensaje || 'Operación realizada.'
        );

        await cargarEstado();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    }
}

// =====================================================
// CONTROL DE PRÉSTAMOS PARA PERSONAL
// =====================================================

function renderPrestamosAdmin() {
    const tbody = $('tablaPrestamosAdmin');
    tbody.innerHTML = '';

    if (!estadoDB.prestamos.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="empty">
                    No hay préstamos registrados.
                </td>
            </tr>
        `;
        return;
    }

    const fechaDesde = $('filtroPrestamoDesde').value;
    const fechaHasta = $('filtroPrestamoHasta').value;
    const estadoFiltro = $('filtroPrestamoEstado').value;

    const prestamosFiltrados = estadoDB.prestamos.filter(p => {
        const fechaSolicitud = String(p.fecha_solicitud || '').slice(0, 10);

        if (fechaDesde && (!fechaSolicitud || fechaSolicitud < fechaDesde)) {
            return false;
        }

        if (fechaHasta && (!fechaSolicitud || fechaSolicitud > fechaHasta)) {
            return false;
        }

        if (estadoFiltro && p.estado !== estadoFiltro) {
            return false;
        }

        return true;
    });

    if (!prestamosFiltrados.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="empty">
                    No hay préstamos que coincidan con los filtros.
                </td>
            </tr>
        `;
        return;
    }

    prestamosFiltrados.forEach(p => {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>#${Number(p.id_prestamo)}</td>
            <td>${escapar(p.nombre_completo)}</td>
            <td>${escapar(p.boleta || '—')}</td>
            <td>${escapar(p.titulo || '—')}</td>
            <td>${badgeEstado(p.estado)}</td>
            <td>${escapar(formatearFechaLocal(p.fecha_limite))}</td>
            <td></td>
        `;

        const celda = tr.lastElementChild;

        if (p.estado === 'Activo') {
            const boton = document.createElement('button');

            boton.className = 'btn warning small';
            boton.textContent = 'Devolver';

            boton.addEventListener('click', () => {
                resolverSolicitud(p.id_prestamo, 'devolver');
            });

            celda.appendChild(boton);
        } else {
            celda.textContent =
                formatearFechaLocal(p.fecha_devolucion_real) || '—';
        }

        tbody.appendChild(tr);
    });
}

// =====================================================
// BLOQUEOS PARA PERSONAL
// =====================================================

function renderBloqueos() {
    const tbody = $('tablaBloqueos');
    tbody.innerHTML = '';

    if (!estadoDB.bloqueos.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="empty">
                    No hay bloqueos registrados.
                </td>
            </tr>
        `;

        return;
    }

    estadoDB.bloqueos.forEach(b => {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>#${Number(b.id_bloqueo)}</td>
            <td>${escapar(b.nombre_completo)}</td>
            <td>${escapar(b.boleta || '—')}</td>
            <td>
                ${escapar(b.tipo_incidencia)}:
                ${escapar(b.descripcion || '')}
            </td>
            <td>${escapar(b.fecha_inicio || '—')}</td>
            <td>
                ${b.activo
                    ? '<span class="badge err">Activo</span>'
                    : '<span class="badge ok">Resuelto</span>'}
            </td>
            <td></td>
        `;

        if (b.activo) {
            const boton = document.createElement('button');

            boton.className = 'btn success small';
            boton.textContent = 'Desbloquear';

            boton.addEventListener('click', () => {
                desbloquear(b.id_bloqueo);
            });

            tr.lastElementChild.appendChild(boton);

        } else {
            tr.lastElementChild.textContent = '—';
        }

        tbody.appendChild(tr);
    });
}

// =====================================================
// USUARIOS: SOLO ADMINISTRADOR
// =====================================================

function renderUsuarios() {
    const tbody = $('tablaUsuarios');
    tbody.innerHTML = '';

    if (!estadoDB.usuarios.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="empty">
                    No hay usuarios registrados.
                </td>
            </tr>
        `;

        return;
    }

    estadoDB.usuarios.forEach(u => {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>${Number(u.id_usuario)}</td>
            <td>${escapar(u.nombre_completo)}</td>
            <td>${escapar(u.tipo_usuario)}</td>
            <td>${escapar(u.boleta || u.numero_empleado || '—')}</td>
            <td>${escapar(u.correo)}</td>
            <td>
                ${u.activo
                    ? '<span class="badge ok">Activo</span>'
                    : '<span class="badge err">Bloqueado</span>'}
            </td>
        `;

        tbody.appendChild(tr);
    });
}

// =====================================================
// REGISTRAR PERSONAL: SOLO ADMINISTRADOR
// =====================================================

$('formRegistrarPersonal').addEventListener('submit', async event => {
    event.preventDefault();

    if (!esAdministrador()) {
        mostrarToast(
            'No tienes permisos para registrar personal.',
            'bad'
        );
        return;
    }

    const boton = event.submitter;
    if (boton) boton.disabled = true;

    const datos = Object.fromEntries(
        new FormData(event.target)
    );

    if (!confirm(
        '¿Confirmas el registro de este nuevo empleado?'
    )) {
        if (boton) boton.disabled = false;
        return;
    }

    try {
        const resultado = await api(
            'registrar_personal.php',
            opcionesJSON(datos)
        );

        mostrarToast(
            resultado.mensaje || 'Personal registrado correctamente.'
        );

        event.target.reset();

        await cargarEstado();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    } finally {
        if (boton) boton.disabled = false;
    }
});

// =====================================================
// PRÉSTAMO DIRECTO
// =====================================================

$('formPrestar').addEventListener('submit', async event => {
    event.preventDefault();

    if (!esPersonal()) {
        mostrarToast('No tienes permisos para realizar esta operación.', 'bad');
        return;
    }

    const datos = Object.fromEntries(
        new FormData(event.target)
    );

    datos.id_ejemplar = Number(datos.id_ejemplar);
    datos.horas_uso = Number(datos.horas_uso);

    if (!confirm('¿Confirmas el préstamo directo en ventanilla?')) {
        return;
    }

    try {
        const resultado = await api(
            'prestar.php',
            opcionesJSON(datos)
        );

        mostrarToast(
            resultado.mensaje || 'Préstamo registrado.'
        );

        event.target.reset();

        await cargarEstado();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    }
});

// =====================================================
// INCIDENCIAS Y SANCIONES
// =====================================================

$('formSancionar').addEventListener('submit', async event => {
    event.preventDefault();

    if (!esPersonal()) {
        mostrarToast('No tienes permisos para realizar esta operación.', 'bad');
        return;
    }

    const datos = Object.fromEntries(
        new FormData(event.target)
    );

    datos.id_prestamo = Number(datos.id_prestamo);

    if (!confirm('¿Confirmas la sanción y el bloqueo de la cuenta?')) {
        return;
    }

    try {
        const resultado = await api(
            'sancionar.php',
            opcionesJSON(datos)
        );

        mostrarToast(
            resultado.mensaje || 'Sanción registrada.'
        );

        event.target.reset();

        await cargarEstado();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    }
});

// =====================================================
// DESBLOQUEAR USUARIO
// =====================================================

async function desbloquear(idBloqueo) {
    if (!esPersonal()) {
        mostrarToast('No tienes permisos para desbloquear cuentas.', 'bad');
        return;
    }

    if (!confirm(
        'Esta operación también registra la devolución del material según el procedimiento actual. ¿Confirmas que el material ya fue recibido?'
    )) {
        return;
    }

    try {
        const resultado = await api(
            'desbloquear.php',
            opcionesJSON({
                id_bloqueo: Number(idBloqueo)
            })
        );

        mostrarToast(
            resultado.mensaje || 'Bloqueo resuelto.'
        );

        await cargarEstado();

    } catch (error) {
        mostrarToast(error.message, 'bad');
    }
}

// =====================================================
// EXPORTAR USUARIOS A CSV
// =====================================================

function exportarExcel() {
    if (!esAdministrador()) {
        mostrarToast('No tienes permisos para exportar usuarios.', 'bad');
        return;
    }

    const filas = [
        [
            'ID',
            'Nombre',
            'Rol',
            'Boleta / Empleado',
            'Correo',
            'Estado'
        ],

        ...estadoDB.usuarios.map(u => [
            u.id_usuario,
            u.nombre_completo,
            u.tipo_usuario,
            u.boleta || u.numero_empleado || '',
            u.correo,
            u.activo ? 'Activo' : 'Bloqueado'
        ])
    ];

    const csv = filas.map(fila =>
        fila.map(valor =>
            `"${String(valor ?? '').replace(/"/g, '""')}"`
        ).join(',')
    ).join('\r\n');

    const blob = new Blob(
        ['\ufeff' + csv],
        { type: 'text/csv;charset=utf-8;' }
    );

    descargarArchivo(blob, 'usuarios_escom.csv');
}

function descargarArchivo(blob, nombre) {
    const url = URL.createObjectURL(blob);

    const enlace = document.createElement('a');
    enlace.href = url;
    enlace.download = nombre;

    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();

    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

// =====================================================
// IMPRIMIR / EXPORTAR PDF
// =====================================================

function exportarPDF() {
    if (!esAdministrador()) {
        mostrarToast('No tienes permisos para exportar usuarios.', 'bad');
        return;
    }

    const ventana = window.open('', '_blank');

    if (!ventana) {
        mostrarToast(
            'Permite las ventanas emergentes para generar el PDF.',
            'bad'
        );

        return;
    }

    const filas = estadoDB.usuarios.map(u => `
        <tr>
            <td>${escapar(u.id_usuario)}</td>
            <td>${escapar(u.nombre_completo)}</td>
            <td>${escapar(u.tipo_usuario)}</td>
            <td>${escapar(u.boleta || u.numero_empleado || '—')}</td>
            <td>${escapar(u.correo)}</td>
            <td>${u.activo ? 'Activo' : 'Bloqueado'}</td>
        </tr>
    `).join('');

    ventana.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Usuarios ESCOM</title>

            <style>
                body {
                    font-family: Arial, sans-serif;
                    padding: 25px;
                }

                h2 {
                    margin-bottom: 5px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 20px;
                }

                th, td {
                    border: 1px solid #bbb;
                    padding: 8px;
                    text-align: left;
                }

                th {
                    background: #ddd;
                }
            </style>
        </head>

        <body>
            <h2>Usuarios registrados — Préstamos ESCOM</h2>

            <p>
                Reporte generado:
                ${escapar(new Date().toLocaleString())}
            </p>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Rol</th>
                        <th>Identificador</th>
                        <th>Correo</th>
                        <th>Estado</th>
                    </tr>
                </thead>

                <tbody>
                    ${filas}
                </tbody>
            </table>

            <script>
                window.onload = () => window.print();
            <\/script>
        </body>
        </html>
    `);

    ventana.document.close();
}

// =====================================================
// INICIO DE LA APLICACIÓN
// =====================================================

document.addEventListener('DOMContentLoaded', async () => {
    $('btnFiltrarPrestamos').addEventListener('click', renderPrestamosAdmin);

    $('btnLimpiarFiltroPrestamos').addEventListener('click', () => {
        $('filtroPrestamoDesde').value = '';
        $('filtroPrestamoHasta').value = '';
        $('filtroPrestamoEstado').value = '';
        renderPrestamosAdmin();
    });

    await recuperarSesion();

    let actualizacionEnCurso = false;

    setInterval(async () => {
        if (!sesion || document.hidden || actualizacionEnCurso) {
            return;
        }

        actualizacionEnCurso = true;

        try {
            await cargarEstado();
        } catch (error) {
            console.warn(
                'No se pudo actualizar el estado automáticamente:',
                error.message
            );
        } finally {
            actualizacionEnCurso = false;
        }
    }, 5000);
});

</script>

</body>
</html>

