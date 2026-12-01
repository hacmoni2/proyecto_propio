<?php

// Configuración de sesión: debe coincidir con login.php.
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
 * Responde en formato JSON y termina la ejecución.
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

// 2. Comprobar que exista una sesión.
if (!isset($_SESSION['usuario']['id_usuario'])) {
    responder(401, [
        'ok' => false,
        'error' => 'Debes iniciar sesión para solicitar material.'
    ]);
}

// 4. Obtener y validar los datos enviados.
$contenido = file_get_contents('php://input');
$input = json_decode($contenido, true);

$data = is_array($input) ? $input : $_POST;

$idUsuario = filter_var(
    $_SESSION['usuario']['id_usuario'],
    FILTER_VALIDATE_INT
);

$idRecurso = filter_var(
    $data['id_recurso'] ?? 0,
    FILTER_VALIDATE_INT
);

$idEjemplar = filter_var(
    $data['id_ejemplar'] ?? 0,
    FILTER_VALIDATE_INT
);

$horasUso = filter_var(
    $data['horas_uso'] ?? $data['horas_limite'] ?? 2,
    FILTER_VALIDATE_INT
);

if ($idUsuario === false || $idUsuario <= 0) {
    responder(401, [
        'ok' => false,
        'error' => 'La sesión no es válida. Inicia sesión nuevamente.'
    ]);
}

// Validar horas de uso.
if ($horasUso === false || $horasUso < 1 || $horasUso > 12) {
    responder(400, [
        'ok' => false,
        'error' => 'Las horas de uso deben estar entre 1 y 12.'
    ]);
}

// Validar selección del material.
if (
    $idRecurso === false
    || $idEjemplar === false
    || $idRecurso < 0
    || $idEjemplar < 0
    || ($idRecurso === 0 && $idEjemplar === 0)
) {
    responder(400, [
        'ok' => false,
        'error' => 'Selecciona un recurso o ejemplar válido.'
    ]);
}

try {
    $pdo = getDB();

    // 5. Verificar la cuenta y el rol actual directamente en la base de datos.
    $usuarioAutenticado = obtenerUsuarioActivo($pdo);

    if ($usuarioAutenticado === null) {
        responder(401, [
            'ok' => false,
            'error' => 'La cuenta no está activa o la sesión no es válida.'
        ]);
    }

    if (!usuarioTieneRol($usuarioAutenticado, ['ESTUDIANTE'])) {
        responder(403, [
            'ok' => false,
            'error' => 'Solo los estudiantes pueden solicitar material.'
        ]);
    }

    $idUsuario = $usuarioAutenticado['id_usuario'];

    // 6. Iniciar transacción.
    $pdo->beginTransaction();

    // 7. Buscar y bloquear un ejemplar disponible.
    if ($idEjemplar > 0) {

        // El estudiante seleccionó un ejemplar específico.
        $sqlEjemplar = "
            SELECT
                e.id_ejemplar,
                e.codigo_inventario,
                e.estado_fisico,
                r.titulo,
                e.id_recurso
            FROM EJEMPLAR e
            INNER JOIN RECURSO r
                ON r.id_recurso = e.id_recurso
            WHERE e.id_ejemplar = :id_ejemplar
        ";

        $parametros = [
            ':id_ejemplar' => $idEjemplar
        ];

        // Si también se envió el recurso, comprobar que coincida.
        if ($idRecurso > 0) {
            $sqlEjemplar .= " AND e.id_recurso = :id_recurso";

            $parametros[':id_recurso'] = $idRecurso;
        }

        $sqlEjemplar .= " FOR UPDATE OF e";

        $stmtEj = $pdo->prepare($sqlEjemplar);
        $stmtEj->execute($parametros);

    } else {

        // El sistema selecciona automáticamente un ejemplar disponible.
        $stmtEj = $pdo->prepare("
            SELECT
                e.id_ejemplar,
                e.codigo_inventario,
                e.estado_fisico,
                r.titulo,
                e.id_recurso
            FROM EJEMPLAR e
            INNER JOIN RECURSO r
                ON r.id_recurso = e.id_recurso
            WHERE e.id_recurso = :id_recurso
              AND e.estado_fisico = 'Disponible'
            ORDER BY e.id_ejemplar ASC
            LIMIT 1
            FOR UPDATE OF e
        ");

        $stmtEj->execute([
            ':id_recurso' => $idRecurso
        ]);
    }

    $ej = $stmtEj->fetch(PDO::FETCH_ASSOC);

    // Comprobar que exista y continúe disponible.
    if (!$ej || $ej['estado_fisico'] !== 'Disponible') {
        $pdo->rollBack();

        responder(400, [
            'ok' => false,
            'error' => 'No hay ejemplares disponibles de este material.'
        ]);
    }

    // 8. Crear la solicitud de préstamo.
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
            'En espera'
        )
        RETURNING
            id_prestamo,
            fecha_solicitud,
            fecha_limite
    ");

    $stmtPrestamo->execute([
        ':id_usuario' => $idUsuario,
        ':horas' => $horasUso
    ]);

    $pRow = $stmtPrestamo->fetch(PDO::FETCH_ASSOC);

    if (!$pRow) {
        throw new RuntimeException(
            'No se pudo crear el registro del préstamo.'
        );
    }

    $idPrestamo = (int) $pRow['id_prestamo'];

    // 9. Registrar el ejemplar solicitado.
    $stmtDet = $pdo->prepare("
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

    $stmtDet->execute([
        ':id_prestamo' => $idPrestamo,
        ':id_ejemplar' => $ej['id_ejemplar'],
        ':observaciones' =>
            "Solicitud en espera ({$horasUso} horas de uso + 10 minutos de gracia)"
    ]);

    // 10. Reservar el ejemplar.
    $stmtReserva = $pdo->prepare("
        UPDATE EJEMPLAR
        SET estado_fisico = 'Reservado'
        WHERE id_ejemplar = :id_ejemplar
          AND estado_fisico = 'Disponible'
    ");

    $stmtReserva->execute([
        ':id_ejemplar' => $ej['id_ejemplar']
    ]);

    if ($stmtReserva->rowCount() !== 1) {
        throw new RuntimeException(
            'El ejemplar dejó de estar disponible.'
        );
    }

    // 11. Confirmar la operación.
    $pdo->commit();

    responder(200, [
        'ok' => true,
        'mensaje' =>
            "Solicitud #{$idPrestamo} enviada. Está en espera de aprobación en ventanilla.",
        'id_prestamo' => $idPrestamo,
        'estado' => 'En espera',
        'recurso' => $ej['titulo'],
        'codigo' => $ej['codigo_inventario'],
        'fecha_solicitud' => $pRow['fecha_solicitud'],
        'fecha_limite' => $pRow['fecha_limite']
    ]);

} catch (Throwable $e) {

    // Revertir cualquier operación incompleta.
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Registrar el error internamente.
    error_log(
        'Error en solicitar.php: ' . $e->getMessage()
    );

    responder(500, [
        'ok' => false,
        'error' => 'No fue posible procesar la solicitud. Inténtalo nuevamente.'
    ]);
}


