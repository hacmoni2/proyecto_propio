<?php

declare(strict_types=1);

// ==========================================================
// 1. CONFIGURACIÓN DE SESIÓN
// ==========================================================

$https = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || filter_var(
        getenv('SESSION_COOKIE_SECURE') ?: 'false',
        FILTER_VALIDATE_BOOLEAN
    )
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

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/db.php';


// ==========================================================
// 2. FUNCIONES AUXILIARES
// ==========================================================

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

/**
 * Comprueba que el rol esté autorizado.
 */
function rolPermitido(string $rol): bool
{
    return in_array(strtoupper(trim($rol)), [
        'ESTUDIANTE',
        'ADMINISTRADOR',
        'PERSONAL'
    ], true);
}

/**
 * Comprueba si una cuenta está activa.
 */
function usuarioActivo(mixed $activo): bool
{
    return in_array(
        $activo,
        [true, 1, '1', 't', 'true'],
        true
    );
}

/**
 * Construye y guarda los datos de sesión.
 */
function guardarSesion(array $user): array
{
    $sesion = [
        'id_usuario' => (int)$user['id_usuario'],
        'nombre_completo' => $user['nombre_completo'],
        'correo' => $user['correo'],
        'tipo_usuario' => strtoupper(trim($user['tipo_usuario'])),
        'boleta' => $user['boleta'],
        'carrera' => $user['carrera'],
        'semestre' => $user['semestre'],
        'numero_empleado' => $user['numero_empleado'],
        'departamento' => $user['departamento']
    ];

    $_SESSION['usuario'] = $sesion;

    // Compatibilidad con los demás endpoints.
    $_SESSION['id_usuario'] = $sesion['id_usuario'];
    $_SESSION['tipo_usuario'] = $sesion['tipo_usuario'];

    return $sesion;
}

/**
 * Elimina completamente la sesión y su cookie.
 */
function destruirSesion(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]);
    }

    session_destroy();
}

/**
 * Consulta los datos actuales de un usuario.
 */
function consultarUsuario(PDO $pdo, int $idUsuario): array|false
{
    $stmt = $pdo->prepare("
        SELECT
            u.id_usuario,
            u.nombre_completo,
            u.correo,
            u.tipo_usuario,
            u.activo,

            est.boleta,
            est.carrera,
            est.semestre,

            pers.numero_empleado,
            pers.departamento

        FROM USUARIO u

        LEFT JOIN ESTUDIANTE est
            ON est.id_usuario = u.id_usuario

        LEFT JOIN PERSONAL_INSTITUCIONAL pers
            ON pers.id_usuario = u.id_usuario

        WHERE u.id_usuario = :id_usuario
        LIMIT 1
    ");

    $stmt->execute([
        ':id_usuario' => $idUsuario
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// ==========================================================
// 3. VALIDAR MÉTODO HTTP
// ==========================================================

$metodo = $_SERVER['REQUEST_METHOD'];

if (!in_array($metodo, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');

    responder(405, [
        'ok' => false,
        'error' => 'Método no permitido.'
    ]);
}


try {

    $pdo = getDB();


    // ======================================================
    // 4. RECUPERAR SESIÓN ACTUAL
    // ======================================================

    if ($metodo === 'GET') {

        if (!isset($_GET['me'])) {
            responder(405, [
                'ok' => false,
                'error' => 'Método no permitido.'
            ]);
        }

        $idUsuario = filter_var(
            $_SESSION['id_usuario'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$idUsuario || $idUsuario <= 0) {
            responder(200, [
                'ok' => true,
                'sesion' => null
            ]);
        }

        $user = consultarUsuario($pdo, $idUsuario);

        if (!$user || !usuarioActivo($user['activo'])) {
            destruirSesion();

            responder(200, [
                'ok' => true,
                'sesion' => null,
                'mensaje' => 'La sesión ya no está activa.'
            ]);
        }

        $rol = strtoupper(trim((string)$user['tipo_usuario']));

        if (!rolPermitido($rol)) {
            destruirSesion();

            responder(200, [
                'ok' => true,
                'sesion' => null
            ]);
        }

        // Los estudiantes necesitan boleta.
        if (
            $rol === 'ESTUDIANTE' &&
            empty($user['boleta'])
        ) {
            destruirSesion();

            responder(200, [
                'ok' => true,
                'sesion' => null
            ]);
        }

        // El personal necesita número de empleado.
        // El administrador no necesita este registro.
        if (
            in_array($rol, [
                'PERSONAL'
            ], true)
            && empty($user['numero_empleado'])
        ) {
            destruirSesion();

            responder(200, [
                'ok' => true,
                'sesion' => null
            ]);
        }

        $sesion = guardarSesion($user);

        responder(200, [
            'ok' => true,
            'sesion' => $sesion
        ]);
    }


    // ======================================================
    // 5. RECIBIR DATOS DEL POST
    // ======================================================

    $contenido = file_get_contents('php://input');

    $input = json_decode($contenido, true);

    $data = is_array($input) ? $input : $_POST;


    // ======================================================
    // 6. CERRAR SESIÓN
    // ======================================================

    if (!empty($data['logout'])) {

        destruirSesion();

        responder(200, [
            'ok' => true,
            'mensaje' => 'Sesión cerrada correctamente.',
            'sesion' => null
        ]);
    }


    // ======================================================
    // 7. RECUPERAR CREDENCIALES
    // ======================================================

    // Todos los usuarios ingresan mediante correo electrónico.
    $correo = trim((string)(
        $data['correo']
        ?? $data['identificador']
        ?? ''
    ));

    $password = (string)(
        $data['password']
        ?? $data['contrasena']
        ?? ''
    );


    // ======================================================
    // 8. VALIDAR CAMPOS
    // ======================================================

    if ($correo === '' || $password === '') {
        responder(400, [
            'ok' => false,
            'error' => 'Ingresa tu correo electrónico y contraseña.'
        ]);
    }

    if (
        strlen($correo) > 254 ||
        strlen($password) > 4096 ||
        !filter_var($correo, FILTER_VALIDATE_EMAIL)
    ) {
        responder(400, [
            'ok' => false,
            'error' => 'Ingresa un correo electrónico válido y una contraseña permitida.'
        ]);
    }


    // ======================================================
    // 9. BUSCAR USUARIO POR CORREO
    // ======================================================

    $stmt = $pdo->prepare("
        SELECT
            u.id_usuario,
            u.nombre_completo,
            u.correo,
            u.password_hash,
            u.tipo_usuario,
            u.activo,

            est.boleta,
            est.carrera,
            est.semestre,

            pers.numero_empleado,
            pers.departamento

        FROM USUARIO u

        LEFT JOIN ESTUDIANTE est
            ON est.id_usuario = u.id_usuario

        LEFT JOIN PERSONAL_INSTITUCIONAL pers
            ON pers.id_usuario = u.id_usuario

        WHERE LOWER(u.correo) = LOWER(:correo)

        LIMIT 1
    ");

    $stmt->execute([
        ':correo' => $correo
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);


    // ======================================================
    // 10. COMPROBAR CREDENCIALES
    // ======================================================

    if (
        !$user ||
        empty($user['password_hash']) ||
        !password_verify(
            $password,
            (string)$user['password_hash']
        )
    ) {
        responder(401, [
            'ok' => false,
            'error' => 'Correo electrónico o contraseña incorrectos.'
        ]);
    }


    // ======================================================
    // 11. COMPROBAR ESTADO DE LA CUENTA
    // ======================================================

    if (!usuarioActivo($user['activo'])) {
        responder(403, [
            'ok' => false,
            'error' => 'La cuenta está inactiva. Contacta al administrador.'
        ]);
    }


    // ======================================================
    // 12. VALIDAR ROL
    // ======================================================

    $rol = strtoupper(trim((string)$user['tipo_usuario']));

    if (!rolPermitido($rol)) {
        responder(403, [
            'ok' => false,
            'error' => 'El tipo de usuario no está autorizado.'
        ]);
    }


    // ======================================================
    // 13. VALIDAR PERFIL
    // ======================================================

    if (
        $rol === 'ESTUDIANTE' &&
        empty($user['boleta'])
    ) {
        responder(403, [
            'ok' => false,
            'error' => 'La cuenta no tiene un perfil de estudiante válido.'
        ]);
    }

    // Solo el personal necesita número de empleado.
    // El administrador puede iniciar sesión sin ese registro.
    if (
        in_array($rol, [
            'PERSONAL'
        ], true)
        && empty($user['numero_empleado'])
    ) {
        responder(403, [
            'ok' => false,
            'error' => 'La cuenta de personal no tiene un perfil válido.'
        ]);
    }


    // ======================================================
    // 14. REGENERAR IDENTIFICADOR DE SESIÓN
    // ======================================================

    if (!session_regenerate_id(true)) {
        throw new RuntimeException(
            'No fue posible renovar el identificador de sesión.'
        );
    }


    // ======================================================
    // 15. GUARDAR SESIÓN
    // ======================================================

    $sesion = guardarSesion($user);


    // ======================================================
    // 16. RESPUESTA EXITOSA
    // ======================================================

    responder(200, [
        'ok' => true,
        'mensaje' => 'Inicio de sesión correcto.',
        'sesion' => $sesion
    ]);

} catch (Throwable $e) {

    error_log(
        'Error en login.php: ' . $e->getMessage()
    );

    responder(500, [
        'ok' => false,
        'error' => 'No fue posible procesar la solicitud. Intenta nuevamente.'
    ]);
}

