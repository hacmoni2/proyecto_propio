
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

// 2. Verificar sesión.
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

$identificador = trim((string)($data['identificador'] ?? ''));

$idEjemplar = filter_var(
    $data['id_ejemplar'] ?? 0,
    FILTER_VALIDATE_INT
);

$horasLimite = filter_var(
    $data['horas_limite'] ?? 24,
    FILTER_VALIDATE_INT
);

$enviarAviso = filter_var(
    $data['enviar_aviso'] ?? false,
    FILTER_VALIDATE_BOOLEAN
);

// Validar identificador.
if ($identificador === '' || strlen($identificador) > 150) {
    responder(400, [
        'ok' => false,
        'error' => 'Indica una boleta o correo válido.'
    ]);
}

// Validar ejemplar.
if ($idEjemplar === false || $idEjemplar <= 0) {
    responder(400, [
        'ok' => false,
        'error' => 'Selecciona un ejemplar válido.'
    ]);
}

// Validar duración.
// Se permite un máximo de 168 horas (7 días).
if (
    $horasLimite === false
    || $horasLimite < 1
    || $horasLimite > 168
) {
    responder(400, [
        'ok' => false,
        'error' => 'El tiempo del préstamo debe estar entre 1 y 168 horas.'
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
            'error' => 'No tienes permisos para registrar préstamos en ventanilla.'
        ]);
    }

    // 6. Iniciar transacción.
    $pdo->beginTransaction();

    // 6. Buscar al estudiante por correo o boleta.
    $stmtUser = $pdo->prepare("
        SELECT
            u.id_usuario,
            u.nombre_completo,
            u.correo,
            est.boleta
        FROM USUARIO u
        INNER JOIN ESTUDIANTE est
            ON est.id_usuario = u.id_usuario
        WHERE u.activo = TRUE
          AND u.tipo_usuario = 'ESTUDIANTE'
          AND (
              LOWER(u.correo) = LOWER(:correo)
              OR est.boleta = :boleta
          )
        LIMIT 1
        FOR UPDATE OF u
    ");

    $stmtUser->execute([
        ':correo' => $identificador,
        ':boleta' => $identificador
    ]);

    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $pdo->rollBack();

        responder(404, [
            'ok' => false,
            'error' => 'Estudiante no encontrado o cuenta bloqueada.'
        ]);
    }

    // 7. Buscar y bloquear el ejemplar.
    $stmtEj = $pdo->prepare("
        SELECT
            e.id_ejemplar,
            e.codigo_inventario,
            e.estado_fisico,
            r.titulo
        FROM EJEMPLAR e
        INNER JOIN RECURSO r
            ON e.id_recurso = r.id_recurso
        WHERE e.id_ejemplar = :id_ejemplar
        FOR UPDATE OF e
    ");

    $stmtEj->execute([
        ':id_ejemplar' => $idEjemplar
    ]);

    $ej = $stmtEj->fetch(PDO::FETCH_ASSOC);

    if (!$ej || $ej['estado_fisico'] !== 'Disponible') {
        $pdo->rollBack();

        responder(400, [
            'ok' => false,
            'error' => 'El ejemplar seleccionado no está disponible.'
        ]);
    }

    // 8. Registrar préstamo activo.
    $stmtPrestamo = $pdo->prepare("
        INSERT INTO PRESTAMO (
            id_usuario,
            fecha_solicitud,
            fecha_limite,
            estado
        )
        VALUES (
            :id_usuario,
            CURRENT_TIMESTAMP,
            CURRENT_TIMESTAMP
                + make_interval(hours => CAST(:horas AS INTEGER))
                + INTERVAL '10 minutes',
            'Activo'
        )
        RETURNING
            id_prestamo,
            fecha_limite
    ");

    $stmtPrestamo->execute([
        ':id_usuario' => $user['id_usuario'],
        ':horas' => $horasLimite
    ]);

    $prestamoRow = $stmtPrestamo->fetch(PDO::FETCH_ASSOC);

    if (!$prestamoRow) {
        throw new RuntimeException(
            'No se pudo registrar el préstamo.'
        );
    }

    $idPrestamo = (int)$prestamoRow['id_prestamo'];

    // 9. Registrar detalle del préstamo.
    $stmtDetalle = $pdo->prepare("
        INSERT INTO DETALLE_PRESTAMO (
            id_prestamo,
            id_ejemplar,
            observaciones_entrega
        )
        VALUES (
            :id_prestamo,
            :id_ejemplar,
            :observaciones
        )
    ");

    $stmtDetalle->execute([
        ':id_prestamo' => $idPrestamo,
        ':id_ejemplar' => $idEjemplar,
        ':observaciones' => 'Entregado en módulo ESCOM IIA'
    ]);

    // 10. Cambiar el estado del ejemplar.
    $stmtActualizar = $pdo->prepare("
        UPDATE EJEMPLAR
        SET estado_fisico = 'Prestado'
        WHERE id_ejemplar = :id_ejemplar
          AND estado_fisico = 'Disponible'
    ");

    $stmtActualizar->execute([
        ':id_ejemplar' => $idEjemplar
    ]);

    if ($stmtActualizar->rowCount() !== 1) {
        throw new RuntimeException(
            'El ejemplar dejó de estar disponible.'
        );
    }

    // 11. Confirmar el préstamo.
    $pdo->commit();

    // 12. Enviar aviso después de confirmar la operación.
    // Si el correo falla, el préstamo permanece registrado.
    $correoEnviado = false;

    if ($enviarAviso) {
        $asunto = "Recordatorio de tiempo límite - Préstamo #{$idPrestamo} ESCOM IIA";

        $cuerpo = "Hola {$user['nombre_completo']},\n\n"
            . "Se ha registrado tu préstamo #{$idPrestamo}.\n"
            . "Material: {$ej['titulo']}\n"
            . "Código de inventario: {$ej['codigo_inventario']}\n"
            . "Fecha límite: {$prestamoRow['fecha_limite']}\n\n"
            . "Recuerda entregar el material a tiempo para evitar sanciones.\n";

        try {
            $correoEnviado = enviarNotificacion(
                $user['correo'],
                $asunto,
                $cuerpo
            );
        } catch (Throwable $mailError) {
            error_log(
                'Error al enviar aviso del préstamo #' .
                $idPrestamo . ': ' . $mailError->getMessage()
            );
        }
    }

    // 13. Responder al cliente.
    responder(200, [
        'ok' => true,
        'mensaje' =>
            "Préstamo #{$idPrestamo} registrado para {$user['nombre_completo']}.",
        'id_prestamo' => $idPrestamo,
        'estado' => 'Activo',
        'estudiante' => $user['nombre_completo'],
        'boleta' => $user['boleta'],
        'recurso' => $ej['titulo'],
        'codigo' => $ej['codigo_inventario'],
        'fecha_limite' => $prestamoRow['fecha_limite'],
        'correo_enviado' => $correoEnviado
    ]);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Error al registrar préstamo en ventanilla: ' .
        $e->getMessage()
    );

    responder(500, [
        'ok' => false,
        'error' => 'No fue posible registrar el préstamo. Inténtalo nuevamente.'
    ]);
}
