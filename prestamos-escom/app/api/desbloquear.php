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

// 4. Obtener y validar datos.
$contenido = file_get_contents('php://input');
$input = json_decode($contenido, true);

$data = is_array($input) ? $input : $_POST;

$idBloqueo = filter_var(
    $data['id_bloqueo'] ?? 0,
    FILTER_VALIDATE_INT
);

if ($idBloqueo === false || $idBloqueo <= 0) {
    responder(400, [
        'ok' => false,
        'error' => 'Indica un bloqueo válido.'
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
            'error' => 'No tienes permisos para desbloquear estudiantes.'
        ]);
    }

    // 6. Iniciar transacción.
    $pdo->beginTransaction();

    // 7. Buscar y bloquear el registro de bloqueo.
    $stmtB = $pdo->prepare("
        SELECT
            b.id_bloqueo,
            b.id_usuario,
            b.id_incidencia,
            b.activo,
            i.id_prestamo,
            i.resuelta,
            u.nombre_completo,
            u.correo,
            u.tipo_usuario
        FROM BLOQUEO_USUARIO b
        INNER JOIN INCIDENCIA i
            ON b.id_incidencia = i.id_incidencia
        INNER JOIN USUARIO u
            ON b.id_usuario = u.id_usuario
        WHERE b.id_bloqueo = :id_bloqueo
        FOR UPDATE OF b, i, u
    ");

    $stmtB->execute([
        ':id_bloqueo' => $idBloqueo
    ]);

    $bloqueo = $stmtB->fetch(PDO::FETCH_ASSOC);

    if (!$bloqueo) {
        $pdo->rollBack();

        responder(404, [
            'ok' => false,
            'error' => 'Bloqueo no encontrado.'
        ]);
    }

    if (strtoupper($bloqueo['tipo_usuario']) !== 'ESTUDIANTE') {
        $pdo->rollBack();

        responder(403, [
            'ok' => false,
            'error' => 'Solamente se pueden desbloquear cuentas de estudiantes.'
        ]);
    }

    // 8. Comprobar que el bloqueo siga activo.
    if (!$bloqueo['activo']) {
        $pdo->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'Este bloqueo ya fue levantado anteriormente.'
        ]);
    }

    if ($bloqueo['resuelta']) {
        $pdo->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'La incidencia ya fue resuelta.'
        ]);
    }

    if (empty($bloqueo['id_prestamo'])) {
        $pdo->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'La incidencia no tiene un préstamo asociado.'
        ]);
    }

    $idPrestamo = (int)$bloqueo['id_prestamo'];

    // 9. Bloquear y comprobar el préstamo.
    $stmtPrestamo = $pdo->prepare("
        SELECT id_prestamo, estado, fecha_devolucion_real
        FROM PRESTAMO
        WHERE id_prestamo = :id_prestamo
        FOR UPDATE
    ");

    $stmtPrestamo->execute([
        ':id_prestamo' => $idPrestamo
    ]);

    $prestamo = $stmtPrestamo->fetch(PDO::FETCH_ASSOC);

    if (!$prestamo) {
        $pdo->rollBack();

        responder(404, [
            'ok' => false,
            'error' => 'No se encontró el préstamo asociado al bloqueo.'
        ]);
    }

    // 10. Obtener y bloquear los ejemplares del préstamo.
    $stmtEjemplares = $pdo->prepare("
        SELECT
            dp.id_ejemplar,
            e.estado_fisico
        FROM DETALLE_PRESTAMO dp
        INNER JOIN EJEMPLAR e
            ON e.id_ejemplar = dp.id_ejemplar
        WHERE dp.id_prestamo = :id_prestamo
        FOR UPDATE OF dp, e
    ");

    $stmtEjemplares->execute([
        ':id_prestamo' => $idPrestamo
    ]);

    $ejemplares = $stmtEjemplares->fetchAll(PDO::FETCH_ASSOC);

    if (count($ejemplares) === 0) {
        $pdo->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'El préstamo no tiene ejemplares registrados.'
        ]);
    }

    // 11. Si el préstamo sigue activo, registrar su devolución.
    if ($prestamo['estado'] === 'Activo') {

        foreach ($ejemplares as $ejemplar) {
            if ($ejemplar['estado_fisico'] !== 'Prestado') {
                $pdo->rollBack();

                responder(409, [
                    'ok' => false,
                    'error' => 'El estado de uno o más ejemplares no permite registrar la devolución.'
                ]);
            }
        }

        $stmtDevolucion = $pdo->prepare("
            UPDATE PRESTAMO
            SET estado = 'Devuelto',
                fecha_devolucion_real = CURRENT_TIMESTAMP
            WHERE id_prestamo = :id_prestamo
              AND estado = 'Activo'
        ");

        $stmtDevolucion->execute([
            ':id_prestamo' => $idPrestamo
        ]);

        if ($stmtDevolucion->rowCount() !== 1) {
            throw new RuntimeException(
                'No se pudo registrar la devolución.'
            );
        }

        // Liberar los ejemplares.
        $stmtLiberar = $pdo->prepare("
            UPDATE EJEMPLAR
            SET estado_fisico = 'Disponible'
            WHERE id_ejemplar = :id_ejemplar
              AND estado_fisico = 'Prestado'
        ");

        foreach ($ejemplares as $ejemplar) {
            $stmtLiberar->execute([
                ':id_ejemplar' => $ejemplar['id_ejemplar']
            ]);

            if ($stmtLiberar->rowCount() !== 1) {
                throw new RuntimeException(
                    'No se pudo liberar uno de los ejemplares.'
                );
            }
        }

        // Registrar observaciones de devolución.
        $stmtObservaciones = $pdo->prepare("
            UPDATE DETALLE_PRESTAMO
            SET observaciones_devolucion = :observaciones
            WHERE id_prestamo = :id_prestamo
        ");

        $stmtObservaciones->execute([
            ':observaciones' => 'Devuelto en ventanilla. Incidencia atendida.',
            ':id_prestamo' => $idPrestamo
        ]);

    } elseif ($prestamo['estado'] === 'Devuelto') {

        // La devolución ya existe: verificarla sin repetirla.
        if (empty($prestamo['fecha_devolucion_real'])) {
            $pdo->rollBack();

            responder(409, [
                'ok' => false,
                'error' => 'El préstamo aparece devuelto, pero no tiene fecha de devolución registrada.'
            ]);
        }

        foreach ($ejemplares as $ejemplar) {
            if ($ejemplar['estado_fisico'] !== 'Disponible') {
                $pdo->rollBack();

                responder(409, [
                    'ok' => false,
                    'error' => 'El préstamo aparece devuelto, pero uno o más ejemplares no están disponibles.'
                ]);
            }
        }

    } else {
        $pdo->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'El estado actual del préstamo no permite levantar este bloqueo.'
        ]);
    }

    // 14. Levantar el bloqueo.
    $stmtDesbloqueo = $pdo->prepare("
        UPDATE BLOQUEO_USUARIO
        SET activo = FALSE,
            fecha_fin = CURRENT_TIMESTAMP
        WHERE id_bloqueo = :id_bloqueo
          AND activo = TRUE
    ");

    $stmtDesbloqueo->execute([
        ':id_bloqueo' => $idBloqueo
    ]);

    if ($stmtDesbloqueo->rowCount() !== 1) {
        throw new RuntimeException(
            'No se pudo levantar el bloqueo.'
        );
    }

    // 15. Resolver la incidencia.
    $stmtIncidencia = $pdo->prepare("
        UPDATE INCIDENCIA
        SET resuelta = TRUE,
            fecha_resolucion = CURRENT_TIMESTAMP
        WHERE id_incidencia = :id_incidencia
          AND resuelta = FALSE
    ");

    $stmtIncidencia->execute([
        ':id_incidencia' => $bloqueo['id_incidencia']
    ]);

    if ($stmtIncidencia->rowCount() !== 1) {
        throw new RuntimeException(
            'No se pudo resolver la incidencia.'
        );
    }

    // 16. Comprobar si quedan otros bloqueos activos.
    $stmtOtros = $pdo->prepare("
        SELECT COUNT(*)
        FROM BLOQUEO_USUARIO
        WHERE id_usuario = :id_usuario
          AND activo = TRUE
    ");

    $stmtOtros->execute([
        ':id_usuario' => $bloqueo['id_usuario']
    ]);

    $otrosBloqueos = (int)$stmtOtros->fetchColumn();

    $cuentaDesbloqueada = false;

    // Solo reactivar la cuenta si ya no tiene bloqueos activos.
    if ($otrosBloqueos === 0) {
        $stmtActivar = $pdo->prepare("
            UPDATE USUARIO
            SET activo = TRUE
            WHERE id_usuario = :id_usuario
        ");

        $stmtActivar->execute([
            ':id_usuario' => $bloqueo['id_usuario']
        ]);

        $cuentaDesbloqueada = true;
    }

    // 17. Confirmar operación.
    $pdo->commit();

    // 18. Notificar al estudiante cuando se levante la sanción.
    $correoEnviado = false;

    $asunto = 'Sanción levantada - Préstamos ESCOM IIA';

    $cuerpo =
        "Hola {$bloqueo['nombre_completo']},\n\n"
        . "Te informamos que la sanción relacionada con el préstamo #{$idPrestamo} ha sido levantada.\n"
        . "La incidencia correspondiente quedó resuelta.\n\n";

    if ($cuentaDesbloqueada) {
        $cuerpo .= "Tu cuenta se encuentra activa nuevamente y puedes utilizar el sistema de préstamos.\n";
    } else {
        $cuerpo .= "Tu sanción fue levantada, pero tu cuenta continúa inactiva porque todavía tienes {$otrosBloqueos} bloqueo(s) activo(s).\n"
            . "Será necesario resolver los bloqueos restantes para recuperar el acceso.\n";
    }

    $cuerpo .= "\nAtentamente,\nPréstamos ESCOM IIA";

    try {
        $correoEnviado = enviarNotificacion(
            $bloqueo['correo'],
            $asunto,
            $cuerpo
        );
    } catch (Throwable $mailError) {
        error_log(
            'Error al enviar aviso de desbloqueo: ' .
            $mailError->getMessage()
        );
    }

    responder(200, [
        'ok' => true,
        'mensaje' => $cuentaDesbloqueada
            ? "Bloqueo #{$idBloqueo} levantado. La devolución fue registrada y la cuenta de {$bloqueo['nombre_completo']} está activa."
            : "Bloqueo #{$idBloqueo} levantado y devolución registrada. El estudiante todavía tiene otros bloqueos activos.",
        'id_bloqueo' => $idBloqueo,
        'id_prestamo' => $idPrestamo,
        'cuenta_activa' => $cuentaDesbloqueada,
        'otros_bloqueos' => $otrosBloqueos,
        'correo_enviado' => $correoEnviado
    ]);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Error en desbloquear.php: ' . $e->getMessage()
    );

    responder(500, [
        'ok' => false,
        'error' => 'No fue posible procesar el desbloqueo. Inténtalo nuevamente.'
    ]);
}

