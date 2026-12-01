<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/db.php';

function responderRecuperacion(int $codigo, array $datos): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

$mensajeGenerico = [
    'ok' => true,
    'mensaje' => 'Si el correo está registrado, recibirás un enlace para recuperar tu contraseña.'
];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderRecuperacion(405, [
            'ok' => false,
            'error' => 'Método no permitido.'
        ]);
    }

    $entrada = json_decode(file_get_contents('php://input'), true);

    if (!is_array($entrada)) {
        responderRecuperacion(400, [
            'ok' => false,
            'error' => 'Los datos enviados no son válidos.'
        ]);
    }

    $correo = strtolower(trim((string)($entrada['correo'] ?? '')));

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        responderRecuperacion(400, [
            'ok' => false,
            'error' => 'Introduce un correo electrónico válido.'
        ]);
    }

    $db = getDB();

    $consulta = $db->prepare("
        SELECT id_usuario, correo
        FROM USUARIO
        WHERE LOWER(correo) = LOWER(:correo)
          AND activo = TRUE
        LIMIT 1
    ");

    $consulta->execute([':correo' => $correo]);
    $usuario = $consulta->fetch(PDO::FETCH_ASSOC);

    // No revelar si el correo existe.
    if (!$usuario) {
        responderRecuperacion(200, $mensajeGenerico);
    }

    // Evitar solicitudes repetidas durante un minuto.
    $limite = $db->prepare("
        SELECT 1
        FROM recuperacion_password
        WHERE id_usuario = :id_usuario
          AND usado = FALSE
          AND expira_en > CURRENT_TIMESTAMP
          AND creado_en > CURRENT_TIMESTAMP - INTERVAL '1 minute'
        LIMIT 1
    ");

    $limite->execute([
        ':id_usuario' => $usuario['id_usuario']
    ]);

    if ($limite->fetchColumn()) {
        responderRecuperacion(200, $mensajeGenerico);
    }

    // Crear un token criptográficamente seguro.
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);

    $db->beginTransaction();

    // Invalidar enlaces anteriores del mismo usuario.
    $invalidar = $db->prepare("
        UPDATE recuperacion_password
        SET usado = TRUE
        WHERE id_usuario = :id_usuario
          AND usado = FALSE
    ");

    $invalidar->execute([
        ':id_usuario' => $usuario['id_usuario']
    ]);

    // Guardar únicamente el hash del token.
    $insertar = $db->prepare("
        INSERT INTO recuperacion_password (
            id_usuario,
            token_hash,
            expira_en,
            usado
        )
        VALUES (
            :id_usuario,
            :token_hash,
            CURRENT_TIMESTAMP + INTERVAL '30 minutes',
            FALSE
        )
        RETURNING id_recuperacion
    ");

    $insertar->execute([
        ':id_usuario' => $usuario['id_usuario'],
        ':token_hash' => $tokenHash
    ]);

    $idRecuperacion = $insertar->fetchColumn();

    $db->commit();

    // Construir la dirección pública de la aplicación.
    $appUrl = trim((string)(getenv('APP_URL') ?: ''));

    if ($appUrl === '') {
        $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';

        if ($proto !== '') {
            $proto = trim(explode(',', $proto)[0]);
        } else {
            $proto = (
                !empty($_SERVER['HTTPS']) &&
                $_SERVER['HTTPS'] !== 'off'
            ) ? 'https' : 'http';
        }

        $host = $_SERVER['HTTP_HOST'] ?? '';

        if (
            !in_array($proto, ['http', 'https'], true) ||
            !preg_match('/\A[a-zA-Z0-9.-]+(?::\d{1,5})?\z/', $host)
        ) {
            throw new RuntimeException('No se pudo determinar la dirección pública.');
        }

        $appUrl = $proto . '://' . $host;
    }

    $partes = parse_url($appUrl);

    if (
        $partes === false ||
        !in_array($partes['scheme'] ?? '', ['http', 'https'], true) ||
        empty($partes['host']) ||
        isset($partes['user']) ||
        isset($partes['pass'])
    ) {
        throw new RuntimeException('La dirección de la aplicación no es válida.');
    }

    $enlace = rtrim($appUrl, '/') .
        '/index.php?token=' . urlencode($token);

    $cuerpo = "Hola,\n\n";
    $cuerpo .= "Recibimos una solicitud para cambiar la contraseña ";
    $cuerpo .= "de tu cuenta de Préstamos ESCOM.\n\n";
    $cuerpo .= "Para establecer una nueva contraseña, abre el siguiente enlace:\n\n";
    $cuerpo .= $enlace . "\n\n";
    $cuerpo .= "Este enlace caduca en 30 minutos y solo puede utilizarse una vez.\n";
    $cuerpo .= "Si no solicitaste este cambio, puedes ignorar este mensaje.\n\n";
    $cuerpo .= "Préstamos ESCOM IIA";

    $detalleError = null;

    if (!enviarNotificacion(
        $usuario['correo'],
        'Recuperación de contraseña - Préstamos ESCOM',
        $cuerpo,
        $detalleError
    )) {
        $invalidarToken = $db->prepare("
            UPDATE recuperacion_password
            SET usado = TRUE
            WHERE id_recuperacion = :id
        ");

        $invalidarToken->execute([':id' => $idRecuperacion]);

        error_log('Error al enviar correo de recuperación: ' . $detalleError);
    }

    responderRecuperacion(200, $mensajeGenerico);

} catch (Throwable $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Error en solicitud de recuperación: ' . $error->getMessage());

    responderRecuperacion(500, [
        'ok' => false,
        'error' => 'No fue posible procesar la solicitud. Inténtalo más tarde.'
    ]);
}
