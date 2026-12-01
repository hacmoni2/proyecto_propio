<?php

/**
 * ==========================================================
 * CONEXIÓN A POSTGRESQL
 * ==========================================================
 */

function getDB(): PDO {

    $host = getenv('DB_HOST') ?: 'db';
    $port = getenv('DB_PORT') ?: '5432';
    $db   = getenv('DB_NAME') ?: 'prestamos_escom';
    $user = getenv('DB_USER') ?: 'admin_bd';
    $pass = getenv('DB_PASS');

    // No permitir conexiones con contraseñas predeterminadas.
    if ($pass === false || $pass === '') {
        throw new RuntimeException(
            'La variable DB_PASS no está configurada.'
        );
    }

    $dsn = "pgsql:host=$host;port=$port;dbname=$db";

    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}


/**
 * ==========================================================
 * LECTURA DE RESPUESTAS SMTP
 * ==========================================================
 */

function leerSMTP($socket): string {

    $data = '';

    while (($line = fgets($socket, 512)) !== false) {

        $data .= $line;

        // Una respuesta SMTP termina cuando el cuarto carácter
        // es un espacio, no un guion.
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }

    return $data;
}


/**
 * Comprueba los códigos de respuesta del servidor SMTP.
 */

function verificarRespuestaSMTP(
    $socket,
    array $codigos,
    string $operacion,
    ?string &$detalleError = null
): bool {

    $respuesta = leerSMTP($socket);

    $codigo = (int)substr($respuesta, 0, 3);

    if (!in_array($codigo, $codigos, true)) {

        error_log(
            "Error SMTP durante {$operacion}: " .
            trim($respuesta)
        );

        $detalleError = "El servidor de correo rechazó la operación: {$operacion}.";

        return false;
    }

    return true;
}


/**
 * ==========================================================
 * DETECCIÓN DEL SERVIDOR SMTP
 * ==========================================================
 */

function detectarHostSMTP(string $remitente): string {

    $dominio = strtolower(
        substr(strrchr($remitente, '@') ?: '', 1)
    );

    if ($dominio === 'gmail.com') {
        return 'smtp.gmail.com';
    }

    return 'smtp.office365.com';
}


/**
 * ==========================================================
 * ENVÍO DE NOTIFICACIONES
 * ==========================================================
 */

function enviarNotificacion(
    string $para,
    string $asunto,
    string $cuerpo,
    ?string &$detalleError = null
): bool {

    $detalleError = null;

    $para = trim($para);

    // Validar correo destinatario.
    if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {

        $detalleError = 'El correo destino no tiene un formato válido.';

        return false;
    }

    // Evitar inyección de encabezados.
    if (
        preg_match('/[\r\n]/', $asunto) ||
        preg_match('/[\r\n]/', $para)
    ) {

        $detalleError = 'Los datos del correo contienen caracteres no permitidos.';

        return false;
    }

    $smtpUser = trim((string)(
        getenv('SMTP_USER') ?:
        getenv('GMAIL_USER') ?:
        ''
    ));

    $smtpPass = trim((string)(
        getenv('SMTP_PASS') ?:
        getenv('GMAIL_APP_PASSWORD') ?:
        ''
    ));

    $smtpHost = trim((string)(getenv('SMTP_HOST') ?: ''));

    $smtpPort = (int)(getenv('SMTP_PORT') ?: 587);

    // Verificar configuración.
    if (
        $smtpUser === '' ||
        $smtpPass === '' ||
        !filter_var($smtpUser, FILTER_VALIDATE_EMAIL)
    ) {

        $detalleError = 'La configuración SMTP está incompleta o es inválida.';

        return false;
    }

    if ($smtpPort < 1 || $smtpPort > 65535) {

        $detalleError = 'El puerto SMTP no es válido.';

        return false;
    }

    if ($smtpHost === '') {
        $smtpHost = detectarHostSMTP($smtpUser);
    }

    $socket = @fsockopen(
        $smtpHost,
        $smtpPort,
        $errno,
        $errstr,
        10
    );

    if (!$socket) {

        error_log(
            "Error de conexión SMTP: {$errstr} ({$errno})"
        );

        $detalleError = 'No fue posible conectar con el servidor de correo.';

        return false;
    }

    // Evitar conexiones bloqueadas indefinidamente.
    stream_set_timeout($socket, 15);

    try {

        // 1. Saludo inicial.
        if (!verificarRespuestaSMTP(
            $socket,
            [220],
            'Conexión inicial',
            $detalleError
        )) {
            return false;
        }

        // 2. Identificación del cliente.
        fwrite($socket, "EHLO localhost\r\n");

        if (!verificarRespuestaSMTP(
            $socket,
            [250],
            'EHLO',
            $detalleError
        )) {
            return false;
        }

        // 3. Solicitar conexión cifrada.
        fwrite($socket, "STARTTLS\r\n");

        if (!verificarRespuestaSMTP(
            $socket,
            [220],
            'STARTTLS',
            $detalleError
        )) {
            return false;
        }

        // 4. Activar TLS.
        $crypto = @stream_socket_enable_crypto(
            $socket,
            true,
            STREAM_CRYPTO_METHOD_TLS_CLIENT
        );

        if ($crypto !== true) {

            $detalleError = 'No fue posible establecer una conexión TLS segura.';

            return false;
        }

        // 5. Volver a identificarse después de TLS.
        fwrite($socket, "EHLO localhost\r\n");

        if (!verificarRespuestaSMTP(
            $socket,
            [250],
            'EHLO después de TLS',
            $detalleError
        )) {
            return false;
        }

        // 6. Autenticación.
        fwrite($socket, "AUTH LOGIN\r\n");

        if (!verificarRespuestaSMTP(
            $socket,
            [334],
            'Inicio de autenticación',
            $detalleError
        )) {
            return false;
        }

        fwrite(
            $socket,
            base64_encode($smtpUser) . "\r\n"
        );

        if (!verificarRespuestaSMTP(
            $socket,
            [334],
            'Usuario SMTP',
            $detalleError
        )) {
            return false;
        }

        fwrite(
            $socket,
            base64_encode(str_replace(' ', '', $smtpPass)) . "\r\n"
        );

        if (!verificarRespuestaSMTP(
            $socket,
            [235],
            'Autenticación SMTP',
            $detalleError
        )) {
            return false;
        }

        // 7. Establecer remitente.
        fwrite(
            $socket,
            "MAIL FROM:<{$smtpUser}>\r\n"
        );

        if (!verificarRespuestaSMTP(
            $socket,
            [250],
            'MAIL FROM',
            $detalleError
        )) {
            return false;
        }

        // 8. Establecer destinatario.
        fwrite(
            $socket,
            "RCPT TO:<{$para}>\r\n"
        );

        if (!verificarRespuestaSMTP(
            $socket,
            [250, 251],
            'RCPT TO',
            $detalleError
        )) {
            return false;
        }

        // 9. Preparar el contenido.
        fwrite($socket, "DATA\r\n");

        if (!verificarRespuestaSMTP(
            $socket,
            [354],
            'DATA',
            $detalleError
        )) {
            return false;
        }

        // Convertir saltos de línea a formato SMTP.
        $cuerpo = str_replace(
            ["\r\n", "\r"],
            "\n",
            $cuerpo
        );

        $lineas = explode("\n", $cuerpo);

        // Escapar líneas que comiencen con un punto.
        foreach ($lineas as &$linea) {

            if (str_starts_with($linea, '.')) {
                $linea = '.' . $linea;
            }
        }

        unset($linea);

        $cuerpoSMTP = implode("\r\n", $lineas);

        // 10. Construir encabezados.
        $headers  = "From: Préstamos ESCOM IIA <{$smtpUser}>\r\n";
        $headers .= "To: <{$para}>\r\n";
        $headers .= "Subject: =?UTF-8?B?" .
            base64_encode($asunto) . "?=\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/plain; charset=utf-8\r\n";
        $headers .= "Content-Transfer-Encoding: 8bit\r\n";
        $headers .= "\r\n";

        // 11. Enviar mensaje.
        fwrite(
            $socket,
            $headers . $cuerpoSMTP . "\r\n.\r\n"
        );

        if (!verificarRespuestaSMTP(
            $socket,
            [250],
            'Envío del mensaje',
            $detalleError
        )) {
            return false;
        }

        // 12. Cerrar sesión SMTP.
        fwrite($socket, "QUIT\r\n");

        verificarRespuestaSMTP(
            $socket,
            [221],
            'Cierre SMTP',
            $detalleError
        );

        return true;

    } catch (Throwable $e) {

        error_log(
            'Error interno SMTP: ' . $e->getMessage()
        );

        $detalleError = 'Ocurrió un error durante el envío del correo.';

        return false;

    } finally {

        if (is_resource($socket)) {
            fclose($socket);
        }
    }
}

