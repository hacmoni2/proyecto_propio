<?php

// Configuración de sesión compatible con login.php.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

$httpsActivo = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || filter_var(
        getenv('SESSION_COOKIE_SECURE') ?: 'false',
        FILTER_VALIDATE_BOOLEAN
    )
);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $httpsActivo,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Respuesta JSON estandarizada.
 */
function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// 1. Validar método HTTP.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    responder(405, [
        'ok' => false,
        'error' => 'Método no permitido.'
    ]);
}

// 2. Comprobar sesión.
if (!isset($_SESSION['usuario']['id_usuario'])) {
    responder(401, [
        'ok' => false,
        'error' => 'Debes iniciar sesión.'
    ]);
}

// 4. Obtener datos.
$contenido = file_get_contents('php://input');
$input = json_decode($contenido, true);

$data = is_array($input) ? $input : $_POST;

$idPrestamo = filter_var(
    $data['id_prestamo'] ?? 0,
    FILTER_VALIDATE_INT
);

$accion = strtolower(
    trim((string)($data['accion'] ?? 'aceptar'))
);

$horasUso = filter_var(
    $data['horas_uso'] ?? 2,
    FILTER_VALIDATE_INT
);

// Validar identificador.
if ($idPrestamo === false || $idPrestamo <= 0) {
    responder(400, [
        'ok' => false,
        'error' => 'Indica un ID de solicitud o préstamo válido.'
    ]);
}

// Validar acción.
$accionesPermitidas = [
    'aceptar',
    'rechazar',
    'devolver'
];

if (!in_array($accion, $accionesPermitidas, true)) {
    responder(400, [
        'ok' => false,
        'error' => 'Acción no reconocida.'
    ]);
}

// Validar horas únicamente cuando se aprueba.
if (
    $accion === 'aceptar'
    && ($horasUso === false || $horasUso < 1 || $horasUso > 12)
) {
    responder(400, [
        'ok' => false,
        'error' => 'Las horas de uso deben estar entre 1 y 12.'
    ]);
}

try {
    $pdo = getDB();

    // 5. Verificar cuenta activa y rol actual del trabajador.
    $usuarioAutenticado = obtenerUsuarioActivo($pdo);

    if ($usuarioAutenticado === null) {
        responder(401, [
            'ok' => false,
            'error' => 'Tu cuenta no está activa o la sesión no es válida.'
        ]);
    }

    if (!usuarioTieneRol($usuarioAutenticado, ['ADMINISTRADOR', 'PERSONAL'])) {
        responder(403, [
            'ok' => false,
            'error' => 'No tienes permisos para administrar préstamos.'
        ]);
    }

    // 6. Iniciar transacción.
    $pdo->beginTransaction();

    // 7. Buscar y bloquear el préstamo.
    $stmt = $pdo->prepare("
        SELECT
            p.id_prestamo,
            p.id_usuario,
            p.estado,
            u.tipo_usuario,
            u.nombre_completo,
            u.correo,
            est.boleta
        FROM PRESTAMO p
        INNER JOIN USUARIO u
            ON u.id_usuario = p.id_usuario
        LEFT JOIN ESTUDIANTE est
            ON est.id_usuario = u.id_usuario
        WHERE p.id_prestamo = :id_prestamo
        FOR UPDATE OF p
    ");

    $stmt->execute([
        ':id_prestamo' => $idPrestamo
    ]);

    $prestamo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$prestamo) {
        $pdo->rollBack();

        responder(404, [
            'ok' => false,
            'error' => 'Solicitud o préstamo no encontrado.'
        ]);
    }

    if (strtoupper($prestamo['tipo_usuario']) !== 'ESTUDIANTE') {
        $pdo->rollBack();

        responder(403, [
            'ok' => false,
            'error' => 'Esta operación solamente está permitida para préstamos de estudiantes.'
        ]);
    }

    // 8. Obtener y bloquear el ejemplar relacionado.
    $stmtDetalle = $pdo->prepare("
        SELECT
            dp.id_ejemplar,
            e.codigo_inventario,
            e.estado_fisico,
            r.titulo
        FROM DETALLE_PRESTAMO dp
        INNER JOIN EJEMPLAR e
            ON e.id_ejemplar = dp.id_ejemplar
        INNER JOIN RECURSO r
            ON r.id_recurso = e.id_recurso
        WHERE dp.id_prestamo = :id_prestamo
        FOR UPDATE OF e
    ");

    $stmtDetalle->execute([
        ':id_prestamo' => $idPrestamo
    ]);

    $ejemplar = $stmtDetalle->fetch(PDO::FETCH_ASSOC);

    if (!$ejemplar) {
        $pdo->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'El préstamo no tiene un ejemplar asociado.'
        ]);
    }

    // 9. Procesar aprobación.
    if ($accion === 'aceptar') {

        // Solo se pueden aprobar solicitudes pendientes.
        if ($prestamo['estado'] !== 'En espera') {
            $pdo->rollBack();

            responder(409, [
                'ok' => false,
                'error' => 'Esta solicitud ya fue procesada o no está pendiente.'
            ]);
        }

        // El ejemplar debe estar reservado por la solicitud.
        if ($ejemplar['estado_fisico'] !== 'Reservado') {
            $pdo->rollBack();

            responder(409, [
                'ok' => false,
                'error' => 'El ejemplar no está reservado. No se puede aprobar esta solicitud.'
            ]);
        }

        // Activar el préstamo y establecer fecha límite.
        $upd = $pdo->prepare("
            UPDATE PRESTAMO
            SET estado = 'Activo',
                fecha_solicitud = CURRENT_TIMESTAMP,
                fecha_limite = CURRENT_TIMESTAMP
                    + make_interval(hours => CAST(:horas AS INTEGER))
                    + INTERVAL '10 minutes'
            WHERE id_prestamo = :id_prestamo
              AND estado = 'En espera'
            RETURNING fecha_solicitud, fecha_limite
        ");

        $upd->execute([
            ':id_prestamo' => $idPrestamo,
            ':horas' => $horasUso
        ]);

        $fechas = $upd->fetch(PDO::FETCH_ASSOC);

        if (!$fechas) {
            throw new RuntimeException(
                'No se pudo actualizar el préstamo.'
            );
        }

        // Cambiar el ejemplar de reservado a prestado.
        $updEjemplar = $pdo->prepare("
            UPDATE EJEMPLAR
            SET estado_fisico = 'Prestado'
            WHERE id_ejemplar = :id_ejemplar
              AND estado_fisico = 'Reservado'
        ");

        $updEjemplar->execute([
            ':id_ejemplar' => $ejemplar['id_ejemplar']
        ]);

        if ($updEjemplar->rowCount() !== 1) {
            throw new RuntimeException(
                'No se pudo actualizar el estado del ejemplar.'
            );
        }

        // Registrar observaciones de entrega.
        $updDetalle = $pdo->prepare("
            UPDATE DETALLE_PRESTAMO
            SET observaciones_entrega = :observaciones
            WHERE id_prestamo = :id_prestamo
        ");

        $updDetalle->execute([
            ':observaciones' =>
                "Aprobado en ventanilla ({$horasUso} horas + 10 minutos de tolerancia)",
            ':id_prestamo' => $idPrestamo
        ]);

        $pdo->commit();

        responder(200, [
            'ok' => true,
            'mensaje' =>
                "Préstamo #{$idPrestamo} aceptado para {$prestamo['nombre_completo']}.",
            'id_prestamo' => $idPrestamo,
            'estado' => 'Activo',
            'fecha_solicitud' => $fechas['fecha_solicitud'],
            'fecha_limite' => $fechas['fecha_limite']
        ]);
    }

    // 10. Procesar rechazo.
    if ($accion === 'rechazar') {

        // Solo se pueden rechazar solicitudes pendientes.
        if ($prestamo['estado'] !== 'En espera') {
            $pdo->rollBack();

            responder(409, [
                'ok' => false,
                'error' => 'Solo se pueden rechazar solicitudes que estén en espera.'
            ]);
        }

        // Liberar el ejemplar reservado.
        $updEjemplar = $pdo->prepare("
            UPDATE EJEMPLAR
            SET estado_fisico = 'Disponible'
            WHERE id_ejemplar = :id_ejemplar
              AND estado_fisico = 'Reservado'
        ");

        $updEjemplar->execute([
            ':id_ejemplar' => $ejemplar['id_ejemplar']
        ]);

        if ($updEjemplar->rowCount() !== 1) {
            throw new RuntimeException(
                'No se pudo liberar el ejemplar reservado.'
            );
        }

        // Actualizar solicitud.
        $upd = $pdo->prepare("
            UPDATE PRESTAMO
            SET estado = 'Rechazado'
            WHERE id_prestamo = :id_prestamo
              AND estado = 'En espera'
        ");

        $upd->execute([
            ':id_prestamo' => $idPrestamo
        ]);

        if ($upd->rowCount() !== 1) {
            throw new RuntimeException(
                'No se pudo rechazar la solicitud.'
            );
        }

        $pdo->commit();

        responder(200, [
            'ok' => true,
            'mensaje' =>
                "Solicitud #{$idPrestamo} rechazada y ejemplar liberado.",
            'id_prestamo' => $idPrestamo,
            'estado' => 'Rechazado'
        ]);
    }

    // 11. Procesar devolución.
    if ($accion === 'devolver') {

        // Solo se pueden devolver préstamos activos.
        if ($prestamo['estado'] !== 'Activo') {
            $pdo->rollBack();

            responder(409, [
                'ok' => false,
                'error' => 'Solo se pueden devolver préstamos que estén activos.'
            ]);
        }

        // El ejemplar debe estar prestado.
        if ($ejemplar['estado_fisico'] !== 'Prestado') {
            $pdo->rollBack();

            responder(409, [
                'ok' => false,
                'error' => 'El ejemplar no tiene un estado válido para registrar su devolución.'
            ]);
        }

        // Registrar la devolución.
        $upd = $pdo->prepare("
            UPDATE PRESTAMO
            SET estado = 'Devuelto',
                fecha_devolucion_real = CURRENT_TIMESTAMP
            WHERE id_prestamo = :id_prestamo
              AND estado = 'Activo'
        ");

        $upd->execute([
            ':id_prestamo' => $idPrestamo
        ]);

        if ($upd->rowCount() !== 1) {
            throw new RuntimeException(
                'No se pudo registrar la devolución.'
            );
        }

        // Liberar el ejemplar.
        $updEjemplar = $pdo->prepare("
            UPDATE EJEMPLAR
            SET estado_fisico = 'Disponible'
            WHERE id_ejemplar = :id_ejemplar
              AND estado_fisico = 'Prestado'
        ");

        $updEjemplar->execute([
            ':id_ejemplar' => $ejemplar['id_ejemplar']
        ]);

        if ($updEjemplar->rowCount() !== 1) {
            throw new RuntimeException(
                'No se pudo liberar el ejemplar.'
            );
        }

        // Registrar observaciones de devolución.
        $updDetalle = $pdo->prepare("
            UPDATE DETALLE_PRESTAMO
            SET observaciones_devolucion = 'Devuelto en ventanilla'
            WHERE id_prestamo = :id_prestamo
        ");

        $updDetalle->execute([
            ':id_prestamo' => $idPrestamo
        ]);

        $pdo->commit();

        responder(200, [
            'ok' => true,
            'mensaje' =>
                "Devolución registrada para el préstamo #{$idPrestamo}.",
            'id_prestamo' => $idPrestamo,
            'estado' => 'Devuelto'
        ]);
    }

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Error en aprobar_solicitud.php: ' . $e->getMessage()
    );

    responder(500, [
        'ok' => false,
        'error' => 'No fue posible procesar la operación. Inténtalo nuevamente.'
    ]);
}

