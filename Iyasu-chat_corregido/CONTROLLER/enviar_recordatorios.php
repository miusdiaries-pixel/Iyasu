<?php
// CONTROLLER/enviar_recordatorios.php
session_start();
header('Content-Type: application/json');
require_once 'conexion.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$response = ['status' => 'error', 'message' => ''];

if (!isset($_SESSION['id_profesional'])) {
    $response['message'] = 'Profesional no autenticado.';
    echo json_encode($response);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];

try {
    // Obtener citas próximas (próximas 24 horas)
    $stmt = $conexion->prepare("
        SELECT c.id_cita, c.fecha, c.hora, p.nombres, p.apellidos, u.correo_electronico 
        FROM citas c 
        INNER JOIN paciente p ON c.id_paciente = p.id_usuario 
        INNER JOIN usuario u ON p.id_usuario = u.id_usuario 
        WHERE c.id_profesional = ? 
        AND c.estado = 'confirmada' 
        AND c.fecha = CURDATE() + INTERVAL 1 DAY
    ");
    $stmt->bind_param("i", $profesional_id);
    $stmt->execute();
    $citas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (empty($citas)) {
        $response['status'] = 'success';
        $response['message'] = 'No hay citas próximas para recordar.';
        echo json_encode($response);
        exit();
    }

    require_once 'libs/PHPMailer/src/Exception.php';
    require_once 'libs/PHPMailer/src/PHPMailer.php';
    require_once 'libs/PHPMailer/src/SMTP.php';

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'iyasuoficial@gmail.com';
    $mail->Password = 'hzrrihgekzmrcfrp';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom('iyasuoficial@gmail.com', 'Iyasu');

    $enviados = 0;
    foreach ($citas as $cita) {
        try {
            $mail->clearAddresses();
            $mail->addAddress($cita['correo_electronico']);
            
            $mail->isHTML(true);
            $mail->Subject = 'Recordatorio de Cita - Iyasu';
            
            $fecha_formateada = date('d/m/Y', strtotime($cita['fecha']));
            $hora_formateada = date('h:i A', strtotime($cita['hora']));
            
            $mail->Body = "
                <html>
                <body>
                    <h2>Recordatorio de Cita</h2>
                    <p>Hola <strong>{$cita['nombres']} {$cita['apellidos']}</strong>,</p>
                    <p>Te recordamos que tienes una cita programada para:</p>
                    <p><strong>Fecha:</strong> {$fecha_formateada}<br>
                    <strong>Hora:</strong> {$hora_formateada}</p>
                    <p>Por favor, asegúrate de estar puntual.</p>
                    <p>Si necesitas reprogramar, contacta con tu profesional.</p>
                    <br>
                    <p>Saludos,<br>El Equipo de Iyasu</p>
                </body>
                </html>
            ";
            
            $mail->send();
            $enviados++;
            
        } catch (Exception $e) {
            error_log("Error enviando recordatorio a {$cita['correo_electronico']}: {$mail->ErrorInfo}");
        }
    }

    $response['status'] = 'success';
    $response['message'] = "Se enviaron {$enviados} recordatorios de " . count($citas) . " citas próximas.";

} catch (Exception $e) {
    $response['message'] = 'Error al procesar recordatorios: ' . $e->getMessage();
}

echo json_encode($response);
?>