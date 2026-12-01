<?php

/**
 * Obtiene el usuario autenticado directamente desde la base de datos.
 *
 * Comprueba que exista en la sesión, que su cuenta siga activa
 * y devuelve su rol actual.
 */
function obtenerUsuarioActivo(PDO $pdo): ?array
{
    $idSesion = $_SESSION['usuario']['id_usuario']
        ?? $_SESSION['id_usuario']
        ?? null;

    $idUsuario = filter_var(
        $idSesion,
        FILTER_VALIDATE_INT
    );

    if ($idUsuario === false || $idUsuario === null || $idUsuario <= 0) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT
            id_usuario,
            tipo_usuario
        FROM USUARIO
        WHERE id_usuario = :id_usuario
          AND activo IS TRUE
        LIMIT 1
    ");

    $stmt->execute([
        ':id_usuario' => $idUsuario
    ]);

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        return null;
    }

    $usuario['id_usuario'] = (int)$usuario['id_usuario'];
    $usuario['tipo_usuario'] = strtoupper(
        trim((string)$usuario['tipo_usuario'])
    );

    return $usuario;
}

/**
 * Comprueba si el usuario tiene alguno de los roles permitidos.
 */
function usuarioTieneRol(array $usuario, array $rolesPermitidos): bool
{
    $rolActual = strtoupper(
        trim((string)($usuario['tipo_usuario'] ?? ''))
    );

    $rolesPermitidos = array_map(
        static fn($rol) => strtoupper(trim((string)$rol)),
        $rolesPermitidos
    );

    return in_array($rolActual, $rolesPermitidos, true);
}
