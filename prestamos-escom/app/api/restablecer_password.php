<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/db.php';

function responderRestablecimiento(int $codigo, array $datos): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderRestablecimiento(405, [
            'ok' => false,
            'error' => 'Método no permitido.'
        ]);
    }

    $entrada = json_decode(file_get_contents('php://input'), true);

    if (!is_array($entrada)) {
        responderRestablecimiento(400, [
            'ok' => false,
            'error' => 'Los datos enviados no son válidos.'
        ]);
    }

    $token = trim((string)($entrada['token'] ?? ''));
    $password = (string)($entrada['password'] ?? '');

    if (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
        responderRestablecimiento(400, [
            'ok' => false,
            'error' => 'El enlace de recuperación no es válido.'
        ]);
    }

    if (strlen($password) < 8 || strlen($password) > 4096) {
        responderRestablecimiento(400, [
            'ok' => false,
            'error' => 'La contraseña debe tener al menos 8 caracteres.'
        ]);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if ($passwordHash === false) {
        throw new RuntimeException('No fue posible proteger la contraseña.');
    }

    $db = getDB();
    $db->beginTransaction();

    // Bloquear el registro para impedir dos usos simultáneos.
    $consulta = $db->prepare("
        SELECT id_recuperacion, id_usuario
        FROM recuperacion_password
        WHERE token_hash = :token_hash
          AND usado = FALSE
          AND expira_en > CURRENT_TIMESTAMP
        FOR UPDATE
    ");

    $consulta->execute([
        ':token_hash' => hash('sha256', $token)
    ]);

    $recuperacion = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$recuperacion) {
        $db->rollBack();

        responderRestablecimiento(400, [
            'ok' => false,
            'error' => 'El enlace ha caducado o ya fue utilizado. Solicita uno nuevo.'
        ]);
    }

    // Actualizar contraseña del usuario.
    $actualizar = $db->prepare("
        UPDATE USUARIO
        SET password_hash = :password_hash
        WHERE id_usuario = :id_usuario
          AND activo = TRUE
    ");

    $actualizar->execute([
        ':password_hash' => $passwordHash,
        ':id_usuario' => $recuperacion['id_usuario']
    ]);

    if ($actualizar->rowCount() !== 1) {
        $db->rollBack();

        responderRestablecimiento(400, [
            'ok' => false,
            'error' => 'No fue posible actualizar la contraseña de esta cuenta.'
        ]);
    }

    // Marcar como usado el enlace y anular los demás.
    $marcarUsado = $db->prepare("
        UPDATE recuperacion_password
        SET usado = TRUE
        WHERE id_usuario = :id_usuario
          AND usado = FALSE
    ");

    $marcarUsado->execute([
        ':id_usuario' => $recuperacion['id_usuario']
    ]);

    $db->commit();

    responderRestablecimiento(200, [
        'ok' => true,
        'mensaje' => 'Tu contraseña se actualizó correctamente. Ya puedes iniciar sesión.'
    ]);

} catch (Throwable $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Error al restablecer contraseña: ' . $error->getMessage());

    responderRestablecimiento(500, [
        'ok' => false,
        'error' => 'No fue posible cambiar la contraseña. Inténtalo más tarde.'
    ]);
}
