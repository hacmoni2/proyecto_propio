<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// Evitar que advertencias de PHP contaminen la respuesta JSON.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$https = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || getenv('SESSION_COOKIE_SECURE') === 'true'
);

// Configuración de sesión.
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

// Conexión a la base de datos.
require_once __DIR__ . '/db.php';

/**
 * Envía una respuesta JSON y termina la ejecución.
 */
function estadoResponder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

try {

    // -----------------------------------------------------
    // 1. VALIDAR MÉTODO HTTP
    // -----------------------------------------------------

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');

        estadoResponder([
            'ok' => false,
            'error' => 'Método no permitido.'
        ], 405);
    }

    // -----------------------------------------------------
    // 2. VALIDAR SESIÓN
    // -----------------------------------------------------

    $idUsuario = filter_var(
        $_SESSION['id_usuario'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$idUsuario || $idUsuario <= 0) {
        estadoResponder([
            'ok' => false,
            'error' => 'No hay una sesión válida.'
        ], 401);
    }

    $pdo = getDB();

    // Verificar que el usuario exista y esté activo.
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
        estadoResponder([
            'ok' => false,
            'error' => 'La cuenta no existe o está desactivada.'
        ], 403);
    }

    $rol = strtoupper(trim($usuario['tipo_usuario']));

    $esPersonal = in_array($rol, [
        'ADMINISTRADOR',
        'PERSONAL'
    ], true);

    $esEstudiante = ($rol === 'ESTUDIANTE');

    if (!$esPersonal && !$esEstudiante) {
        estadoResponder([
            'ok' => false,
            'error' => 'No tienes permisos para consultar esta información.'
        ], 403);
    }

    // -----------------------------------------------------
    // 3. CATEGORÍAS
    // -----------------------------------------------------

    $categorias = $pdo->query("
        SELECT
            c.id_categoria,
            c.nombre,
            c.descripcion
        FROM CATEGORIA c
        WHERE LOWER(c.nombre) NOT LIKE 'electr%'
        ORDER BY c.id_categoria
    ")->fetchAll(PDO::FETCH_ASSOC);

    // -----------------------------------------------------
    // 4. RECURSOS
    // -----------------------------------------------------

    $recursos = $pdo->query("
        SELECT
            r.id_recurso,
            r.id_categoria,
            c.nombre AS categoria,
            r.titulo,
            r.descripcion,
            r.autor_o_marca,

            COUNT(e.id_ejemplar) AS total_ejemplares,

            COUNT(*) FILTER (
                WHERE e.estado_fisico = 'Disponible'
            ) AS disponibles,

            (
                SELECT e2.id_ejemplar
                FROM EJEMPLAR e2
                WHERE e2.id_recurso = r.id_recurso
                  AND e2.estado_fisico = 'Disponible'
                ORDER BY e2.id_ejemplar ASC
                LIMIT 1
            ) AS primer_ejemplar_disponible

        FROM RECURSO r

        JOIN CATEGORIA c
            ON c.id_categoria = r.id_categoria

        LEFT JOIN EJEMPLAR e
            ON e.id_recurso = r.id_recurso

        WHERE LOWER(c.nombre) NOT LIKE 'electr%'

        GROUP BY
            r.id_recurso,
            r.id_categoria,
            c.id_categoria,
            c.nombre,
            r.titulo,
            r.descripcion,
            r.autor_o_marca

        ORDER BY
            c.id_categoria,
            r.id_recurso
    ")->fetchAll(PDO::FETCH_ASSOC);

    // -----------------------------------------------------
    // 5. EJEMPLARES
    // -----------------------------------------------------

    $ejemplares = $pdo->query("
        SELECT
            e.id_ejemplar,
            e.codigo_inventario,
            e.estado_fisico,
            r.id_recurso,
            r.titulo,
            r.autor_o_marca,
            c.id_categoria,
            c.nombre AS categoria

        FROM EJEMPLAR e

        JOIN RECURSO r
            ON e.id_recurso = r.id_recurso

        JOIN CATEGORIA c
            ON r.id_categoria = c.id_categoria

        WHERE LOWER(c.nombre) NOT LIKE 'electr%'

        ORDER BY
            c.id_categoria,
            e.id_ejemplar
    ")->fetchAll(PDO::FETCH_ASSOC);

    // -----------------------------------------------------
    // 6. PRÉSTAMOS
    // -----------------------------------------------------

    $sqlPrestamos = "
        SELECT
            p.id_prestamo,
            p.id_usuario,
            u.nombre_completo,
            u.correo,
            est.boleta,
            est.carrera,
            est.semestre,
            pers.numero_empleado,
            pers.departamento,
            p.fecha_solicitud,
            p.fecha_limite,
            p.fecha_devolucion_real,
            p.estado,
            dp.id_ejemplar,
            dp.observaciones_entrega,
            dp.observaciones_devolucion,
            e.codigo_inventario,
            r.titulo,
            c.nombre AS categoria

        FROM PRESTAMO p

        JOIN USUARIO u
            ON p.id_usuario = u.id_usuario

        LEFT JOIN ESTUDIANTE est
            ON u.id_usuario = est.id_usuario

        LEFT JOIN PERSONAL_INSTITUCIONAL pers
            ON u.id_usuario = pers.id_usuario

        LEFT JOIN DETALLE_PRESTAMO dp
            ON p.id_prestamo = dp.id_prestamo

        LEFT JOIN EJEMPLAR e
            ON dp.id_ejemplar = e.id_ejemplar

        LEFT JOIN RECURSO r
            ON e.id_recurso = r.id_recurso

        LEFT JOIN CATEGORIA c
            ON r.id_categoria = c.id_categoria
    ";

    if ($esEstudiante) {
        $sqlPrestamos .= "
            WHERE p.id_usuario = :id_usuario
        ";
    }

    $sqlPrestamos .= "
        ORDER BY p.id_prestamo DESC
    ";

    $stmt = $pdo->prepare($sqlPrestamos);

    if ($esEstudiante) {
        $stmt->execute([
            ':id_usuario' => $idUsuario
        ]);
    } else {
        $stmt->execute();
    }

    $prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // -----------------------------------------------------
    // 7. USUARIOS Y BLOQUEOS
    // -----------------------------------------------------

    $usuarios = [];
    $bloqueos = [];

    if ($rol === 'ADMINISTRADOR') {

        // Usuarios registrados: solo administrador.
        $usuarios = $pdo->query("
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
                ON u.id_usuario = est.id_usuario

            LEFT JOIN PERSONAL_INSTITUCIONAL pers
                ON u.id_usuario = pers.id_usuario

            ORDER BY u.id_usuario DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

    }

    if ($esPersonal) {

        // Bloqueos e incidencias: administrador y personal.
        $bloqueos = $pdo->query("
            SELECT
                b.id_bloqueo,
                b.id_usuario,
                u.nombre_completo,
                u.correo,
                est.boleta,
                b.id_incidencia,
                i.tipo_incidencia,
                i.descripcion,
                i.resuelta,
                b.fecha_inicio,
                b.fecha_fin,
                b.activo

            FROM BLOQUEO_USUARIO b

            JOIN USUARIO u
                ON b.id_usuario = u.id_usuario

            LEFT JOIN ESTUDIANTE est
                ON u.id_usuario = est.id_usuario

            JOIN INCIDENCIA i
                ON b.id_incidencia = i.id_incidencia

            ORDER BY b.id_bloqueo DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    // -----------------------------------------------------
    // 8. RESPUESTA JSON
    // -----------------------------------------------------

    estadoResponder([
        'ok' => true,
        'rol' => $rol,
        'categorias' => $categorias,
        'recursos' => $recursos,
        'ejemplares' => $ejemplares,
        'prestamos' => $prestamos,
        'usuarios' => $usuarios,
        'bloqueos' => $bloqueos
    ]);

} catch (Throwable $e) {

    error_log(
        'Error en estado.php: ' .
        $e->getMessage() .
        ' en ' .
        $e->getFile() .
        ':' .
        $e->getLine()
    );

    estadoResponder([
        'ok' => false,
        'error' => 'Ocurrió un error al consultar la información del sistema.'
    ], 500);
}

