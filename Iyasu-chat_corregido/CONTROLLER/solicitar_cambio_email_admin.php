<?php
// CONTROLLER/solicitar_cambio_email_admin.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();
header('Content-Type: application/json');

// 1. Verificar que el administrador esté logueado
if (!isset($_SESSION['admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Administrador no autenticado.']);
    exit();
}

$id_usuario = $_SESSION['admin']['id_usuario'];
$response = ['status' => 'error', 'message' => ''];

require_once __DIR__ . '/libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/libs/PHPMailer/src/SMTP.php';
require_once 'conexion.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $new_email = isset($data['new_email']) ? trim($data['new_email']) : '';
    $id_admin = isset($data['id_admin']) ? intval($data['id_admin']) : 0;

    // Validar que el ID del admin coincida con el de la sesión
    if ($id_admin != $id_usuario) {
        $response['message'] = 'No autorizado para realizar esta acción.';
        echo json_encode($response);
        exit();
    }

    if (empty($new_email)) {
        $response['message'] = 'El correo electrónico no puede estar vacío.';
        echo json_encode($response);
        exit();
    }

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
            $response['message'] = 'El nuevo correo electrónico ya está en uso por otro usuario.';
            echo json_encode($response);
            exit();
        }

        // 2. Generar token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // 3. Almacenar o actualizar en la tabla `email_changes`
        $stmt = $conexion->prepare("DELETE FROM email_changes WHERE id_usuario = ?");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $stmt = $conexion->prepare("INSERT INTO email_changes (id_usuario, new_email, token, expires_at) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $id_usuario, $new_email, $token, $expires_at);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al guardar el token de verificación: " . $stmt->error);
        }

        // 4. Enviar el correo electrónico con PHPMailer
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'iyasuoficial@gmail.com';
        $mail->Password   = 'hzrrihgekzmrcfrp';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom('iyasuoficial@gmail.com', 'Iyasu');
        
        $mail->addAddress($new_email); 

        $mail->isHTML(true);                                  
        $mail->Subject = 'Verificación de Cambio de Correo Electrónico - Iyasu Admin'; 

        // Enlace de verificación para administradores
        $verify_link = "http://localhost/Iyasu-chat_corregido/VIEW/Iyasu9.php?token=" . $token . "&type=admin"; 

        $mail->Body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .button { display: inline-block; padding: 12px 24px; background-color: #667eea; color: white; text-decoration: none; border-radius: 5px; }
                    .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <h2>Verificación de Cambio de Correo Electrónico</h2>
                    <p>Hola,</p>
                    <p>Has solicitado cambiar el correo electrónico de tu cuenta de administrador Iyasu a <strong>{$new_email}</strong>.</p>
                    <p>Para confirmar y completar el cambio, haz clic en el siguiente enlace:</p>
                    <p style='text-align: center; margin: 30px 0;'>
                        <a href='{$verify_link}' class='button'>Verificar y Cambiar Correo Electrónico</a>
                    </p>
                    <p><strong>Este enlace expirará en 1 hora.</strong></p>
                    <p>Si no solicitaste este cambio, por favor, ignora este correo.</p>
                    <div class='footer'>
                        <p>Gracias,<br>El Equipo de Iyasu</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        $mail->AltBody = "Hola,\n\nHas solicitado cambiar tu correo electrónico en Iyasu (Administrador).\nPara verificar este cambio, usa el siguiente enlace:\n{$verify_link}\n\nEste enlace expirará en 1 hora.\n\nSi no solicitaste este cambio, ignora este mensaje.\n\nGracias,\nEl Equipo de Iyasu";

        $mail->send();
        
        $response['status'] = 'success';
        $response['message'] = 'Se ha enviado un enlace de verificación a tu nuevo correo electrónico. Por favor, revisa tu bandeja de entrada y sigue las instrucciones para completar el cambio.';

    } catch (Exception $e) {
        error_log("Error al enviar correo de cambio de email para admin: {$mail->ErrorInfo} [Email: {$new_email}]");
        $response['message'] = 'Error al enviar el correo de verificación. Por favor, intenta de nuevo.';
    }

} else {
    $response['message'] = 'Método de solicitud no permitido.';
}

echo json_encode($response);
?>