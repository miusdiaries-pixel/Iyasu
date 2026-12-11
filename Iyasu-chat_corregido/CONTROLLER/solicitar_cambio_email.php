<?php
// CONTROLLER/solicitar_cambio_email.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

session_start();
header('Content-Type: application/json');

// 1. Verificar que el paciente esté logueado
if (!isset($_SESSION['id_paciente'])) {
    echo json_encode(['status' => 'error', 'message' => 'Usuario no autenticado.']);
    exit();
}

$id_usuario = $_SESSION['id_paciente']; // ¡USAR ID_PACIENTE!
$response = ['status' => 'error', 'message' => ''];

// Reemplaza con tus rutas de PHPMailer y conexión
require_once __DIR__ . '/libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/libs/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/conexion.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $new_email = $data['new_email'] ?? '';

    if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Correo electrónico no válido.';
        echo json_encode($response);
        exit();
    }

    try {
        // 1. Verificar si el nuevo email ya está en uso por otro usuario
        $stmt = $conexion->prepare("SELECT id_usuario FROM usuario WHERE correo_electronico = ? AND id_usuario != ?");
        $stmt->bind_param("si", $new_email, $id_usuario);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $response['message'] = 'El nuevo correo electrónico ya está en uso.';
            echo json_encode($response);
            exit();
        }

        // 2. Generar token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // 3. Almacenar o actualizar en la nueva tabla `email_changes`
        $stmt = $conexion->prepare("DELETE FROM email_changes WHERE id_usuario = ?");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $stmt = $conexion->prepare("INSERT INTO email_changes (id_usuario, new_email, token, expires_at) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $id_usuario, $new_email, $token, $expires_at);
        $stmt->execute();

        // 4. Enviar el correo electrónico con PHPMailer
        $mail = new PHPMailer(true);

        // --- Configuración SMTP (Misma que usas en solicitar_restablecimiento.php) ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'iyasuoficial@gmail.com'; // TU CORREO DE ENVÍO
        $mail->Password   = 'hzrrihgekzmrcfrp';     // TU CONTRASEÑA DE APLICACIÓN
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom('iyasuoficial@gmail.com', 'Iyasu');
        
        // Destinatario es el NUEVO correo electrónico
        $mail->addAddress($new_email); 

        // Contenido del correo
        $mail->isHTML(true);                                  
        $mail->Subject = 'Verificación de Cambio de Correo Electrónico Iyasu'; 

        // *** AJUSTA ESTA URL BASE AL ARCHIVO DE VERIFICACIÓN QUE CREARÁS ***
        // Este endpoint debe actualizar el correo en la tabla 'usuario'
        $verify_link = "http://localhost/Iyasu-chat_corregido/VIEW/Iyasu9.php?token=" . $token; 

        $mail->Body = "
            <html>
            <body>
                <p>Hola,</p>
                <p>Has solicitado cambiar el correo electrónico de tu cuenta Iyasu a <strong>{$new_email}</strong>.</p>
                <p>Para confirmar y completar el cambio, haz clic en el siguiente enlace:</p>
                <p><a href='{$verify_link}'>Verificar y Cambiar Correo Electrónico</a></p>
                <p>Este enlace expirará en 1 hora. Si no solicitaste este cambio, por favor, ignora este correo.</p>
                <p>Gracias,</p>
                <p>El Equipo de Iyasu</p>
            </body>
            </html>
        ";
        $mail->AltBody = "Hola, has solicitado cambiar tu correo. Usa este enlace para verificar: {$verify_link}";

        $mail->send();
        
        $response['status'] = 'success';
        $response['message'] = 'Se ha enviado un enlace de verificación a tu nuevo correo electrónico. Por favor, revisa tu bandeja de entrada.';

    } catch (Exception $e) { 
        error_log("Error al enviar correo de cambio de email: {$mail->ErrorInfo} [Email: {$new_email}]");
        $response['message'] = 'Error al enviar el correo de verificación. Intenta de nuevo.';
    }

} else {
    $response['message'] = 'Método de solicitud no permitido.';
}

echo json_encode($response);
?>