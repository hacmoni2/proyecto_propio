<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/db.php';

function responderValidacion(int $codigo, array $datos): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderValidacion(405, [
            'ok' => false,
            'error' => 'Método no permitido.'
        ]);
    }

    $entrada = json_decode(file_get_contents('php://input'), true);

    if (!is_array($entrada)) {
        responderValidacion(400, [
            'ok' => false,
            'error' => 'Los datos enviados no son válidos.'
        ]);
    }

    $token = trim((string)($entrada['token'] ?? ''));

    if (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
        responderValidacion(400, [
            'ok' => false,
            'error' => 'El enlace no es válido o ha caducado. Solicita uno nuevo.'
        ]);
    }

    $db = getDB();

    $consulta = $db->prepare("
        SELECT rp.id_recuperacion
        FROM recuperacion_password AS rp
        INNER JOIN usuario AS u
            ON u.id_usuario = rp.id_usuario
        WHERE rp.token_hash = :token_hash
          AND rp.usado = FALSE
          AND rp.expira_en > CURRENT_TIMESTAMP
          AND u.activo = TRUE
        LIMIT 1
    ");

    $consulta->execute([
        ':token_hash' => hash('sha256', $token)
    ]);

    if (!$consulta->fetch(PDO::FETCH_ASSOC)) {
        responderValidacion(400, [
            'ok' => false,
            'error' => 'El enlace no es válido o ha caducado. Solicita uno nuevo.'
        ]);
    }

    responderValidacion(200, [
        'ok' => true,
        'valido' => true,
        'mensaje' => 'El enlace de recuperación es válido.'
    ]);

} catch (Throwable $error) {
    error_log('Error al validar token de recuperación: ' . $error->getMessage());

    responderValidacion(500, [
        'ok' => false,
        'error' => 'No fue posible validar el enlace. Inténtalo más tarde.'
    ]);
}

