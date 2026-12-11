<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/libs/PHPMailer/src/SMTP.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';

    // Validación de campos vacíos
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $response['message'] = 'Por favor, completa todos los campos del formulario.';
        echo json_encode($response);
        exit();
    }

    // Validación y sanitización de Nombre
    $name = trim($name);
    if (!preg_match("/^[a-zA-Z\s]+$/", $name) || strlen($name) < 2 || strlen($name) > 100) {
        $response['message'] = 'El nombre debe contener solo letras y tener entre 2 y 100 caracteres.';
        echo json_encode($response);
        exit();
    }
    $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

    // Validación y sanitización de Correo
    $email = trim($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $response['message'] = 'Por favor, introduce una dirección de correo válida (máx. 100 caracteres).';
        echo json_encode($response);
        exit();
    }
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);

    // Validación y sanitización de Asunto
    $subject = trim($subject);
    if (strlen($subject) < 5 || strlen($subject) > 100) {
        $response['message'] = 'El asunto debe tener entre 5 y 100 caracteres.';
        echo json_encode($response);
        exit();
    }
    $subject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');

    // Validación y sanitización de Mensaje
    $message = trim($message);
    if (strlen($message) < 10 || strlen($message) > 1000) {
        $response['message'] = 'El mensaje debe tener entre 10 y 1000 caracteres.';
        echo json_encode($response);
        exit();
    }
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

    // Configuración de PHPMailer
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'innovatech.atencion@gmail.com'; 
        $mail->Password   = 'vplzpdkxtvrxyjkt';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($email, $name);
        $mail->addAddress('innovatech.atencion@gmail.com', 'Innovatech'); 
        $mail->addReplyTo($email, $name);

        $mail->isHTML(false); 
        $mail->Subject = "Nuevo mensaje de contacto de Innovatech: $subject";
        $mail->Body    = "Has recibido un nuevo mensaje desde el formulario de contacto de tu sitio web.\n\n" .
                         "Detalles del mensaje:\n\n" .
                         "Nombre: $name\n" .
                         "Correo: $email\n" .
                         "Asunto: $subject\n" .
                         "Mensaje:\n$message";
        
        $mail->send();

        $response['success'] = true;
        $response['message'] = '¡Mensaje enviado con éxito!';
    } catch (Exception $e) {
        $response['message'] = "Error al enviar el mensaje. Error de PHPMailer: {$mail->ErrorInfo}";
        error_log("Error de PHPMailer: {$mail->ErrorInfo}");
    }
} else {
    $response['message'] = 'Método de solicitud no permitido.';
}

echo json_encode($response);
?>