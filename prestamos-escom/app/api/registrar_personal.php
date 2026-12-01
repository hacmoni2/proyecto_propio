<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

function responder(int $codigo, array $datos): void {
    http_response_code($codigo);
    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

try {

    // Solo se permiten solicitudes POST.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(405, [
            'ok' => false,
            'error' => 'Método no permitido.'
        ]);
    }

    // Verificar que exista un identificador de sesión válido.
    $idAdministrador = filter_var(
        $_SESSION['id_usuario'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $idAdministrador === false ||
        $idAdministrador === null ||
        $idAdministrador <= 0
    ) {
        responder(401, [
            'ok' => false,
            'error' => 'Es necesario iniciar sesión.'
        ]);
    }

    $db = getDB();

    // Verificar que la cuenta siga activa en la base de datos.
    $usuarioAutenticado = obtenerUsuarioActivo($db);

    if (!$usuarioAutenticado) {
        responder(401, [
            'ok' => false,
            'error' => 'La sesión no es válida o la cuenta está desactivada.'
        ]);
    }

    // Solo los administradores pueden registrar personal.
    if (!usuarioTieneRol($usuarioAutenticado, ['ADMINISTRADOR'])) {
        responder(403, [
            'ok' => false,
            'error' => 'No tienes permisos para registrar personal.'
        ]);
    }

    // Recibir información JSON.
    $entrada = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($entrada)) {
        responder(400, [
            'ok' => false,
            'error' => 'Los datos enviados no son válidos.'
        ]);
    }

    // Obtener y limpiar los datos.
    $nombre = trim($entrada['nombre_completo'] ?? '');
    $correo = strtolower(trim($entrada['correo'] ?? ''));
    $numeroEmpleado = trim($entrada['numero_empleado'] ?? '');
    // El sistema utiliza un único rol operativo para el personal.
    // Se asigna en el servidor; no se acepta desde el formulario.
    $tipoUsuario = 'PERSONAL';
    $password = $entrada['password'] ?? '';

    // Validar campos obligatorios.
    if (
        $nombre === '' ||
        $correo === '' ||
        $numeroEmpleado === '' ||
        $password === ''
    ) {
        responder(400, [
            'ok' => false,
            'error' => 'Todos los campos son obligatorios.'
        ]);
    }

    // Validar nombre.
    if (mb_strlen($nombre) > 120) {
        responder(400, [
            'ok' => false,
            'error' => 'El nombre no puede superar los 120 caracteres.'
        ]);
    }

    // Validar correo.
    if (
        !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
        mb_strlen($correo, 'UTF-8') > 100
    ) {
        responder(400, [
            'ok' => false,
            'error' => 'El correo no es válido o supera los 100 caracteres.'
        ]);
    }

    // Validar número de empleado.
    if (mb_strlen($numeroEmpleado, 'UTF-8') > 10) {
        responder(400, [
            'ok' => false,
            'error' => 'El número de empleado no puede superar los 10 caracteres.'
        ]);
    }

    // El rol PERSONAL se asigna exclusivamente desde el servidor.

    // Validar contraseña.
    if (strlen($password) < 8) {
        responder(400, [
            'ok' => false,
            'error' => 'La contraseña debe tener al menos 8 caracteres.'
        ]);
    }

    // Generar hash seguro de la contraseña.
    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    if ($passwordHash === false) {
        throw new RuntimeException(
            'No fue posible proteger la contraseña.'
        );
    }

    // Iniciar transacción.
    $db->beginTransaction();

    // Comprobar que el correo no esté registrado.
    $consultaCorreo = $db->prepare("
        SELECT id_usuario
        FROM USUARIO
        WHERE correo = :correo
    ");

    $consultaCorreo->execute([
        ':correo' => $correo
    ]);

    if ($consultaCorreo->fetch()) {
        $db->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'Ya existe una cuenta con ese correo electrónico.'
        ]);
    }

    // Comprobar que el número de empleado no esté registrado.
    $consultaEmpleado = $db->prepare("
        SELECT id_usuario
        FROM PERSONAL_INSTITUCIONAL
        WHERE numero_empleado = :numero_empleado
    ");

    $consultaEmpleado->execute([
        ':numero_empleado' => $numeroEmpleado
    ]);

    if ($consultaEmpleado->fetch()) {
        $db->rollBack();

        responder(409, [
            'ok' => false,
            'error' => 'Ese número de empleado ya está registrado.'
        ]);
    }

    // Crear cuenta en USUARIO.
    $insertarUsuario = $db->prepare("
        INSERT INTO USUARIO (
            nombre_completo,
            correo,
            password_hash,
            tipo_usuario,
            activo
        )
        VALUES (
            :nombre,
            :correo,
            :password_hash,
            :tipo_usuario,
            TRUE
        )
        RETURNING id_usuario
    ");

    $insertarUsuario->execute([
        ':nombre' => $nombre,
        ':correo' => $correo,
        ':password_hash' => $passwordHash,
        ':tipo_usuario' => $tipoUsuario
    ]);

    $idUsuario = $insertarUsuario->fetchColumn();

    // Crear perfil institucional.
    $insertarPersonal = $db->prepare("
        INSERT INTO PERSONAL_INSTITUCIONAL (
            id_usuario,
            numero_empleado
        )
        VALUES (
            :id_usuario,
            :numero_empleado
        )
    ");

    $insertarPersonal->execute([
        ':id_usuario' => $idUsuario,
        ':numero_empleado' => $numeroEmpleado
    ]);

    // Confirmar registro.
    $db->commit();

    responder(201, [
        'ok' => true,
        'mensaje' => 'El personal fue registrado correctamente.',
        'id_usuario' => $idUsuario
    ]);

} catch (PDOException $e) {

    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Error al registrar personal: ' . $e->getMessage());

    responder(500, [
        'ok' => false,
        'error' => 'Ocurrió un error al registrar el personal.'
    ]);

} catch (Throwable $e) {

    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Error en registrar_personal.php: ' . $e->getMessage());

    responder(500, [
        'ok' => false,
        'error' => 'No fue posible completar el registro.'
    ]);
}

