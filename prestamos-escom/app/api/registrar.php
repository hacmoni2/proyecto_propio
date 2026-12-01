<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

function responder(int $codigo, array $respuesta): void {
    http_response_code($codigo);
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

// ==========================================================
// 1. RECIBIR DATOS
// ==========================================================

$input = json_decode(file_get_contents('php://input'), true);

$data = is_array($input) ? $input : $_POST;

// El registro público únicamente permite estudiantes.
$tipoUsuario = 'ESTUDIANTE';

$apPaterno = trim((string)($data['apellido_paterno'] ?? ''));
$apMaterno = trim((string)($data['apellido_materno'] ?? ''));
$nombres   = trim((string)($data['nombres'] ?? ''));

$nombreDirecto = trim((string)(
    $data['nombre'] ?? $data['nombre_completo'] ?? ''
));

$partesNombre = array_values(array_filter(
    [$apPaterno, $apMaterno, $nombres],
    fn($v) => $v !== ''
));

$nombre = !empty($partesNombre)
    ? implode(' ', $partesNombre)
    : $nombreDirecto;

$correo = trim((string)($data['correo'] ?? ''));

$password = (string)(
    $data['password'] ?? $data['contrasena'] ?? ''
);

$boleta = trim((string)($data['boleta'] ?? ''));

$carrera = trim((string)($data['carrera'] ?? ''));

$semestreNum = filter_var(
    $data['semestre'] ?? 1,
    FILTER_VALIDATE_INT
);

// ==========================================================
// 2. VALIDACIONES
// ==========================================================

if ($nombre === '' || $correo === '' || $boleta === '') {
    responder(400, [
        'ok' => false,
        'error' => 'Nombre, correo y boleta son obligatorios.'
    ]);
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    responder(400, [
        'ok' => false,
        'error' => 'Ingresa un correo electrónico válido.'
    ]);
}

if (
    mb_strlen($nombre, 'UTF-8') > 120 ||
    mb_strlen($correo, 'UTF-8') > 100 ||
    mb_strlen($carrera, 'UTF-8') > 100
) {
    responder(400, [
        'ok' => false,
        'error' => 'El nombre admite 120 caracteres, el correo 100 y la carrera 100.'
    ]);
}

if (!preg_match('/^[0-9]{1,10}$/', $boleta)) {
    responder(400, [
        'ok' => false,
        'error' => 'La boleta debe contener únicamente números.'
    ]);
}

if ($password === '' || strlen($password) < 8) {
    responder(400, [
        'ok' => false,
        'error' => 'La contraseña debe tener al menos 8 caracteres.'
    ]);
}

if ($semestreNum === false || $semestreNum < 1 || $semestreNum > 12) {
    responder(400, [
        'ok' => false,
        'error' => 'El semestre debe estar entre 1 y 12.'
    ]);
}

// ==========================================================
// 3. CONEXIÓN A BASE DE DATOS
// ==========================================================

try {

    $pdo = getDB();

    $pdo->beginTransaction();

    // Eliminar registros pendientes vencidos.
    $pdo->exec("
        DELETE FROM REGISTRO_PENDIENTE
        WHERE expira_en < NOW()
    ");

    // ======================================================
    // 4. COMPROBAR SI EL USUARIO YA EXISTE
    // ======================================================

    $stmtExiste = $pdo->prepare("
        SELECT 1
        FROM USUARIO
        WHERE LOWER(correo) = LOWER(:correo)

        UNION

        SELECT 1
        FROM ESTUDIANTE
        WHERE boleta = :boleta

        LIMIT 1
    ");

    $stmtExiste->execute([
        ':correo' => $correo,
        ':boleta' => $boleta
    ]);

    if ($stmtExiste->fetchColumn()) {

        $pdo->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'El correo o la boleta ya están registrados.'
        ]);
    }

    // ======================================================
    // 5. GENERAR CONTRASEÑA CIFRADA Y TOKEN
    // ======================================================

    $hash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    if ($hash === false) {
        throw new RuntimeException(
            'No fue posible generar el hash de la contraseña.'
        );
    }

    $token = bin2hex(random_bytes(32));

    $expiraEn = (new DateTimeImmutable('+10 minutes'))
        ->format('Y-m-d H:i:s');

    // ======================================================
    // 6. GUARDAR REGISTRO PENDIENTE
    // ======================================================

    $stmtPendiente = $pdo->prepare("
        INSERT INTO REGISTRO_PENDIENTE (
            nombre_completo,
            correo,
            tipo_usuario,
            boleta,
            password_hash,
            carrera,
            semestre,
            numero_empleado,
            departamento,
            token,
            expira_en
        )
        VALUES (
            :nombre,
            :correo,
            :tipo_usuario,
            :boleta,
            :hash,
            :carrera,
            :semestre,
            NULL,
            NULL,
            :token,
            :expira_en
        )

        ON CONFLICT (correo) DO UPDATE SET

            nombre_completo = EXCLUDED.nombre_completo,
            tipo_usuario = EXCLUDED.tipo_usuario,
            boleta = EXCLUDED.boleta,
            password_hash = EXCLUDED.password_hash,
            carrera = EXCLUDED.carrera,
            semestre = EXCLUDED.semestre,
            numero_empleado = NULL,
            departamento = NULL,
            token = EXCLUDED.token,
            expira_en = EXCLUDED.expira_en,
            creado_en = CURRENT_TIMESTAMP
    ");

    $stmtPendiente->execute([
        ':nombre'       => $nombre,
        ':correo'       => $correo,
        ':tipo_usuario' => $tipoUsuario,
        ':boleta'       => $boleta,
        ':hash'         => $hash,
        ':carrera'      => $carrera !== '' ? $carrera : null,
        ':semestre'     => $semestreNum,
        ':token'        => $token,
        ':expira_en'    => $expiraEn
    ]);

    // ======================================================
    // 7. CONSTRUIR ENLACE DE VERIFICACIÓN
    // ======================================================

    $appUrl = trim((string)(getenv('APP_URL') ?: ''));

    if ($appUrl === '') {

        $scheme = (
            !empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
        )
            ? $_SERVER['HTTP_X_FORWARDED_PROTO']
            : (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    ? 'https'
                    : 'http'
            );

        $host = $_SERVER['HTTP_HOST'] ?? '';

        if ($host === '') {
            throw new RuntimeException(
                'No se pudo determinar la dirección del servidor.'
            );
        }

        $appUrl = $scheme . '://' . $host;
    }

    $urlParts = parse_url($appUrl);

    if (
        $urlParts === false ||
        !in_array($urlParts['scheme'] ?? '', ['http', 'https'], true) ||
        empty($urlParts['host']) ||
        isset($urlParts['user']) ||
        isset($urlParts['pass'])
    ) {
        throw new RuntimeException(
            'La dirección APP_URL no es válida.'
        );
    }

    $appUrl = rtrim($appUrl, '/');

    $enlaceVerificacion = $appUrl .
        '/verificar.php?token=' . urlencode($token);

    // ======================================================
    // 8. PREPARAR CORREO
    // ======================================================

    $asunto = 'Verifica tu cuenta - Préstamos ESCOM';

    $cuerpo = "Hola {$nombre},\n\n";

    $cuerpo .= "Para activar tu cuenta en el Sistema de Préstamos ESCOM, abre el siguiente enlace:\n\n";

    $cuerpo .= $enlaceVerificacion . "\n\n";

    $cuerpo .= "Información de registro:\n";
    $cuerpo .= "Perfil: Alumno\n";
    $cuerpo .= "Boleta: {$boleta}\n";
    $cuerpo .= "Carrera: " .
        ($carrera !== '' ? $carrera : 'No especificada') . "\n";

    $cuerpo .= "Semestre: {$semestreNum}\n\n";

    $cuerpo .= "El enlace de verificación vence en 10 minutos.\n";

    $cuerpo .= "Si no solicitaste esta cuenta, puedes ignorar este mensaje.\n";

    // ======================================================
    // 9. ENVIAR CORREO DE VERIFICACIÓN
    // ======================================================

    $errorCorreo = null;

    $correoEnviado = enviarNotificacion(
        $correo,
        $asunto,
        $cuerpo,
        $errorCorreo
    );

    if (!$correoEnviado) {

        error_log(
            'Error al enviar correo de registro: ' .
            ($errorCorreo ?? 'Error desconocido')
        );

        $pdo->rollBack();

        responder(500, [
            'ok' => false,
            'error' => 'No se pudo enviar el correo de verificación. Intenta nuevamente.'
        ]);
    }

    // ======================================================
    // 10. CONFIRMAR TRANSACCIÓN
    // ======================================================

    $pdo->commit();

    responder(200, [
        'ok' => true,
        'mensaje' => 'Te enviamos un enlace de verificación a tu correo. Vence en 10 minutos.',
        'tipo_usuario' => 'ESTUDIANTE',
        'boleta' => $boleta,
        'correo_enviado' => true
    ]);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Error en registrar.php: ' . $e->getMessage()
    );

    responder(500, [
        'ok' => false,
        'error' => 'No se pudo completar el registro. Intenta nuevamente.'
    ]);
}

