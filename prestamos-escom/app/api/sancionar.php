<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// Configuración de sesión.
$https = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || getenv('SESSION_COOKIE_SECURE') === 'true'
);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Devuelve una respuesta JSON y finaliza la ejecución.
 */
function sancionResponder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

try {

    // Verificar método HTTP.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');

        sancionResponder([
            'ok' => false,
            'error' => 'Método no permitido.'
        ], 405);
    }

    // Verificar sesión.
    $idAdmin = filter_var(
        $_SESSION['id_usuario'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$idAdmin || $idAdmin <= 0) {
        sancionResponder([
            'ok' => false,
            'error' => 'No hay una sesión válida.'
        ], 401);
    }

    // Leer los datos recibidos.
    $contenido = file_get_contents('php://input');
    $input = json_decode($contenido, true);

    if (!is_array($input)) {
        $input = $_POST;
    }

    $idPrestamo = filter_var(
        $input['id_prestamo'] ?? null,
        FILTER_VALIDATE_INT
    );

    $tipo = trim(
        is_string($input['tipo_incidencia'] ?? null)
            ? $input['tipo_incidencia']
            : 'Retraso'
    );

    $descripcion = trim(
        is_string($input['descripcion'] ?? null)
            ? $input['descripcion']
            : 'Tiempo límite excedido en la entrega del material.'
    );

    if (!$idPrestamo || $idPrestamo <= 0) {
        sancionResponder([
            'ok' => false,
            'error' => 'Selecciona un préstamo válido para sancionar.'
        ], 400);
    }

    if ($tipo === '' || $descripcion === '') {
        sancionResponder([
            'ok' => false,
            'error' => 'El tipo de incidencia y la descripción son obligatorios.'
        ], 400);
    }

    $pdo = getDB();

    // Verificar que la cuenta siga activa en la base de datos.
    $usuarioAutenticado = obtenerUsuarioActivo($pdo);

    if (!$usuarioAutenticado) {
        sancionResponder([
            'ok' => false,
            'error' => 'La sesión no es válida o la cuenta está desactivada.'
        ], 401);
    }

    // Solo administrador y personal pueden aplicar sanciones.
    if (!usuarioTieneRol($usuarioAutenticado, ['ADMINISTRADOR', 'PERSONAL'])) {
        sancionResponder([
            'ok' => false,
            'error' => 'No tienes permisos para aplicar sanciones.'
        ], 403);
    }

    $idAdmin = $usuarioAutenticado['id_usuario'];

    $pdo->beginTransaction();

    // Obtener y bloquear el préstamo y su usuario.
    $stmtP = $pdo->prepare("
        SELECT
            p.id_prestamo,
            p.id_usuario,
            p.estado,
            u.tipo_usuario,
            u.nombre_completo,
            u.correo,
            est.boleta
        FROM PRESTAMO p
        JOIN USUARIO u
            ON p.id_usuario = u.id_usuario
        LEFT JOIN ESTUDIANTE est
            ON u.id_usuario = est.id_usuario
        WHERE p.id_prestamo = :id_prestamo
        FOR UPDATE OF p, u
    ");

    $stmtP->execute([
        ':id_prestamo' => $idPrestamo
    ]);

    $prestamo = $stmtP->fetch(PDO::FETCH_ASSOC);

    if (!$prestamo) {
        $pdo->rollBack();

        sancionResponder([
            'ok' => false,
            'error' => 'Préstamo no encontrado.'
        ], 404);
    }

    if (strtoupper($prestamo['tipo_usuario']) !== 'ESTUDIANTE') {
        $pdo->rollBack();

        sancionResponder([
            'ok' => false,
            'error' => 'Solamente se pueden bloquear cuentas de estudiantes.'
        ], 403);
    }

    // Solamente se pueden sancionar préstamos que continúan activos.
    if ($prestamo['estado'] !== 'Activo') {
        $pdo->rollBack();

        sancionResponder([
            'ok' => false,
            'error' => 'Este préstamo no se encuentra activo y no puede recibir esta sanción.'
        ], 409);
    }

    // Evitar registrar varias incidencias sin resolver para el mismo préstamo.
    $stmtExistente = $pdo->prepare("
        SELECT id_incidencia
        FROM INCIDENCIA
        WHERE id_prestamo = :id_prestamo
          AND resuelta IS FALSE
        LIMIT 1
    ");

    $stmtExistente->execute([
        ':id_prestamo' => $idPrestamo
    ]);

    if ($stmtExistente->fetchColumn()) {
        $pdo->rollBack();

        sancionResponder([
            'ok' => false,
            'error' => 'Este préstamo ya tiene una incidencia pendiente de resolver.'
        ], 409);
    }

    // Registrar la incidencia.
    $stmtInc = $pdo->prepare("
        INSERT INTO INCIDENCIA (
            id_prestamo,
            id_usuario,
            id_administrador,
            tipo_incidencia,
            descripcion,
            fecha_registro,
            resuelta
        )
        VALUES (
            :id_prestamo,
            :id_usuario,
            :id_admin,
            :tipo,
            :descripcion,
            NOW(),
            FALSE
        )
        RETURNING id_incidencia
    ");

    $stmtInc->execute([
        ':id_prestamo' => $idPrestamo,
        ':id_usuario' => $prestamo['id_usuario'],
        ':id_admin' => $idAdmin,
        ':tipo' => $tipo,
        ':descripcion' => $descripcion
    ]);

    $idIncidencia = (int)$stmtInc->fetchColumn();

    // Crear el bloqueo asociado a la incidencia.
    $stmtBloq = $pdo->prepare("
        INSERT INTO BLOQUEO_USUARIO (
            id_usuario,
            id_incidencia,
            fecha_inicio,
            activo
        )
        VALUES (
            :id_usuario,
            :id_incidencia,
            NOW(),
            TRUE
        )
        RETURNING id_bloqueo
    ");

    $stmtBloq->execute([
        ':id_usuario' => $prestamo['id_usuario'],
        ':id_incidencia' => $idIncidencia
    ]);

    $idBloqueo = (int)$stmtBloq->fetchColumn();

    // Bloquear la cuenta del usuario.
    $stmtUsuario = $pdo->prepare("
        UPDATE USUARIO
        SET activo = FALSE
        WHERE id_usuario = :id_usuario
    ");

    $stmtUsuario->execute([
        ':id_usuario' => $prestamo['id_usuario']
    ]);

    /*
     * No se modifica el estado del préstamo.
     * Se conserva como 'Activo' para que el procedimiento de
     * desbloqueo pueda registrar posteriormente la devolución.
     */

    $pdo->commit();

    // Enviar notificación después de confirmar la transacción.
    $boletaTexto = !empty($prestamo['boleta'])
        ? " (Boleta {$prestamo['boleta']})"
        : '';

    $asunto = 'Cuenta bloqueada por incidencia - Préstamos ESCOM';

    $cuerpo =
        "Hola {$prestamo['nombre_completo']}{$boletaTexto},\n\n"
        . "Se ha registrado una incidencia de tipo '{$tipo}' "
        . "en el préstamo #{$idPrestamo}.\n\n"
        . "Motivo: {$descripcion}\n\n"
        . "Tu cuenta ha quedado BLOQUEADA temporalmente "
        . "hasta regularizar la situación del préstamo.\n";

    $correoEnviado = false;

    try {
        $correoEnviado = enviarNotificacion(
            $prestamo['correo'],
            $asunto,
            $cuerpo
        );
    } catch (Throwable $errorCorreo) {
        error_log(
            'Error al enviar notificación de sanción: '
            . $errorCorreo->getMessage()
        );
    }

    sancionResponder([
        'ok' => true,
        'mensaje' => "Sanción aplicada y bloqueo #{$idBloqueo} activado para {$prestamo['nombre_completo']}.",
        'id_incidencia' => $idIncidencia,
        'id_bloqueo' => $idBloqueo,
        'correo_enviado' => (bool)$correoEnviado
    ]);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Error en sancionar.php: ' . $e->getMessage());

    sancionResponder([
        'ok' => false,
        'error' => 'Ocurrió un error al aplicar la sanción.'
    ], 500);
}

