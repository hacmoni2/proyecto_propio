<?php

require_once __DIR__ . '/api/db.php';

header('Content-Type: text/html; charset=utf-8');

$metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$datosSolicitud = ($metodo === 'POST') ? $_POST : $_GET;
$token = trim((string)($datosSolicitud['token'] ?? ''));

$tituloPagina = 'Verificación de cuenta';
$estadoExito = false;
$puedeConfirmar = false;

$mensaje = 'El enlace de verificación no es válido o ha expirado.';
$detalleUsuario = '';

if (!in_array($metodo, ['GET', 'POST'], true)) {
    http_response_code(405);
    $mensaje = 'Método de solicitud no permitido.';
} elseif ($token === '') {
    $mensaje = 'No se recibió ningún token de verificación.';
} elseif (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
    $mensaje = 'El formato del enlace de verificación no es válido.';
} else {

    try {

        $pdo = getDB();

        if ($metodo === 'GET') {

            // GET: solo consulta, nunca modifica la base de datos.
            $stmt = $pdo->prepare("
                SELECT 1
                FROM REGISTRO_PENDIENTE
                WHERE token = :token
                  AND expira_en > CURRENT_TIMESTAMP
            ");

            $stmt->execute([
                ':token' => $token
            ]);

            if ($stmt->fetchColumn()) {
                $puedeConfirmar = true;
                $tituloPagina = 'Confirma tu cuenta';
                $mensaje = 'El enlace es válido. Para completar tu registro, pulsa el botón de confirmación.';
            }

        } else {

            // POST: activación real de la cuenta.
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT
                    id_pendiente,
                    nombre_completo,
                    correo,
                    tipo_usuario,
                    boleta,
                    password_hash,
                    carrera,
                    semestre,
                    numero_empleado,
                    departamento,
                    expira_en
                FROM REGISTRO_PENDIENTE
                WHERE token = :token
                  AND expira_en > CURRENT_TIMESTAMP
                FOR UPDATE
            ");

            $stmt->execute([
                ':token' => $token
            ]);

            $pendiente = $stmt->fetch();

            if (!$pendiente) {

                $pdo->rollBack();

                $mensaje = 'El enlace no es válido, ya fue utilizado o expiró tras los 10 minutos permitidos.';

            } else {

                $rol = strtoupper(
                    trim((string)$pendiente['tipo_usuario'])
                );

                if ($rol !== 'ESTUDIANTE') {
                    throw new RuntimeException(
                        'Tipo de usuario no autorizado para activación pública.'
                    );
                }

                $boleta = trim(
                    (string)($pendiente['boleta'] ?? '')
                );

                $nombre = trim(
                    (string)$pendiente['nombre_completo']
                );

                $correo = strtolower(trim(
                    (string)$pendiente['correo']
                ));

                $carrera = trim(
                    (string)($pendiente['carrera'] ?? '')
                );

                if (
                    $boleta === '' ||
                    $nombre === '' ||
                    !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
                    empty($pendiente['password_hash'])
                ) {
                    throw new RuntimeException(
                        'Los datos del registro pendiente están incompletos.'
                    );
                }

                if (
                    mb_strlen($nombre, 'UTF-8') > 120 ||
                    mb_strlen($correo, 'UTF-8') > 100 ||
                    mb_strlen($carrera, 'UTF-8') > 100
                ) {
                    throw new RuntimeException(
                        'Los datos del registro pendiente superan los límites permitidos.'
                    );
                }

                if (!preg_match('/^[0-9]{1,10}$/', $boleta)) {
                    throw new RuntimeException(
                        'La boleta del registro pendiente no es válida.'
                    );
                }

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
                    throw new RuntimeException(
                        'El correo o la boleta ya pertenecen a una cuenta registrada.'
                    );
                }

                // Crear usuario.
                $stmtUser = $pdo->prepare("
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
                        :hash,
                        'ESTUDIANTE',
                        TRUE
                    )
                    RETURNING id_usuario
                ");

                $stmtUser->execute([
                    ':nombre' => $nombre,
                    ':correo' => $correo,
                    ':hash'   => $pendiente['password_hash']
                ]);

                $idUsuario = (int)$stmtUser->fetchColumn();

                // Crear perfil de estudiante.
                $semestre = (int)(
                    $pendiente['semestre'] ?? 1
                );

                if ($semestre < 1 || $semestre > 12) {
                    $semestre = 1;
                }

                $stmtEst = $pdo->prepare("
                    INSERT INTO ESTUDIANTE (
                        boleta,
                        id_usuario,
                        carrera,
                        semestre
                    )
                    VALUES (
                        :boleta,
                        :id_usuario,
                        :carrera,
                        :semestre
                    )
                ");

                $stmtEst->execute([
                    ':boleta'     => $boleta,
                    ':id_usuario' => $idUsuario,
                    ':carrera'    => $carrera !== '' ? $carrera : null,
                    ':semestre'   => $semestre
                ]);

                // Consumir el token después de activar la cuenta.
                $stmtEliminar = $pdo->prepare("
                    DELETE FROM REGISTRO_PENDIENTE
                    WHERE id_pendiente = :id
                ");

                $stmtEliminar->execute([
                    ':id' => $pendiente['id_pendiente']
                ]);

                $pdo->commit();

                $estadoExito = true;
                $tituloPagina = 'Cuenta verificada';
                $mensaje = "¡Listo, {$nombre}! Tu cuenta ya quedó activada en el sistema.";
                $detalleUsuario = "Alumno · Boleta {$boleta} · Semestre {$semestre}";
            }
        }

    } catch (Throwable $e) {

        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Error en verificar.php: ' . $e->getMessage()
        );

        $tituloPagina = 'No se pudo verificar la cuenta';

        $mensaje = 'Ocurrió un problema al activar tu cuenta. Si el problema continúa, solicita ayuda al administrador del sistema.';
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?>
        — Préstamos ESCOM
    </title>

    <style>

        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --text: #f8fafc;
            --muted: #94a3b8;
            --ok: #10b981;
            --err: #ef4444;
            --accent: #38bdf8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {

            font-family:
                system-ui,
                -apple-system,
                Segoe UI,
                Roboto,
                sans-serif;

            background:
                radial-gradient(
                    circle at top,
                    #1e293b,
                    var(--bg)
                );

            color: var(--text);

            min-height: 100vh;

            display: grid;

            place-items: center;

            padding: 1.25rem;
        }

        .card {

            width: 100%;

            max-width: 460px;

            background: var(--card);

            border: 1px solid rgba(148, 163, 184, 0.2);

            border-radius: 16px;

            padding: 2rem 1.5rem;

            box-shadow:
                0 20px 45px rgba(0, 0, 0, 0.35);

            text-align: center;
        }

        .badge {

            display: inline-block;

            padding: 0.35rem 0.85rem;

            border-radius: 999px;

            font-size: 0.85rem;

            font-weight: 600;

            margin-bottom: 1rem;

            background:
                <?= ($estadoExito || $puedeConfirmar)
                    ? 'rgba(16, 185, 129, 0.16)'
                    : 'rgba(239, 68, 68, 0.16)' ?>;

            color:
                <?= ($estadoExito || $puedeConfirmar)
                    ? 'var(--ok)'
                    : 'var(--err)' ?>;

            border: 1px solid
                <?= ($estadoExito || $puedeConfirmar)
                    ? 'rgba(16, 185, 129, 0.4)'
                    : 'rgba(239, 68, 68, 0.4)' ?>;
        }

        h1 {
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
        }

        p {
            color: var(--muted);
            line-height: 1.55;
            margin-bottom: 1rem;
        }

        .meta {

            background: rgba(15, 23, 42, 0.65);

            border-radius: 10px;

            padding: 0.75rem;

            font-size: 0.9rem;

            color: var(--text);

            margin-bottom: 1.5rem;
        }

        .btn {

            display: inline-block;

            width: 100%;

            padding: 0.85rem 1.2rem;

            border: 0;

            border-radius: 10px;

            background: var(--accent);

            color: #082f49;

            font-family: inherit;

            font-size: 1rem;

            font-weight: 700;

            text-decoration: none;

            cursor: pointer;

            transition: opacity 0.15s ease;
        }

        .btn:hover {
            opacity: 0.9;
        }

    </style>

</head>

<body>

    <main class="card">

        <span class="badge">

            <?= $estadoExito
                ? 'Verificación exitosa'
                : ($puedeConfirmar ? 'Enlace válido' : 'Verificación no completada') ?>

        </span>

        <h1>
            <?= htmlspecialchars(
                $tituloPagina,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </h1>

        <p>
            <?= htmlspecialchars(
                $mensaje,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <?php if ($detalleUsuario !== ''): ?>

            <div class="meta">

                <?= htmlspecialchars(
                    $detalleUsuario,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>

        <?php if ($puedeConfirmar): ?>

            <form method="POST" action="verificar.php">

                <input
                    type="hidden"
                    name="token"
                    value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
                >

                <button class="btn" type="submit">
                    Verificar mi cuenta
                </button>

            </form>

        <?php else: ?>

            <a class="btn" href="/">
                Ir al portal de préstamos
            </a>

        <?php endif; ?>

    </main>

</body>

</html>


