<?php
// Habilitar la visualización de errores solo para desarrollo. Desactívalo en producción.
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// =========================================================================
// CAMBIO 1: INCLUIR PHPMailer MANUALMENTE
// Como descargaste PHPMailer manualmente y lo pusiste en
// C:\xampp\htdocs\Proyecto de Software - Iyasu\CONTROLLER\libs\PHPMailer\src
// Necesitamos incluir cada archivo principal de PHPMailer uno por uno.
// Comentamos o eliminamos la línea de autoload de Composer.
// =========================================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// *** CORREGIDO AQUÍ ***
// '__DIR__' es una constante mágica en PHP que te da el directorio del archivo actual.
// Esto hace que la ruta sea relativa al archivo 'solicitar_restablecimiento.php'.
require_once __DIR__ . '/libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/libs/PHPMailer/src/SMTP.php';

// La siguiente línea es para Composer. Si lo hiciste manual, NO la necesitas.
// require '../../vendor/autoload.php'; 

// =========================================================================
// CAMBIO 2: INCLUIR EL ARCHIVO DE CONEXIÓN A LA BASE DE DATOS
// Nos has dicho que 'conexion.php' está en la misma carpeta que este script
// (ambos en 'CONTROLLER'). Por lo tanto, la ruta es simplemente el nombre del archivo.
// =========================================================================

// *** CORREGIDO AQUÍ ***
require_once __DIR__ . '/conexion.php'; 

// Establecer el encabezado para que el navegador sepa que la respuesta es JSON
header('Content-Type: application/json');

// Inicializar la respuesta predeterminada (en caso de error inesperado)
$response = ['status' => 'error', 'message' => ''];

// Verificar si la solicitud es de tipo POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener los datos RAW de la solicitud POST (el JSON enviado desde JavaScript)
    $data = json_decode(file_get_contents('php://input'), true);

    // Obtener el correo electrónico del JSON, si no existe, será una cadena vacía
    $email = $data['email'] ?? '';

    // Validar que el correo electrónico no esté vacío
    if (empty($email)) {
        $response['message'] = 'Correo electrónico no proporcionado.';
        echo json_encode($response);
        exit(); 
    }

    // SANITIZACIÓN Y VALIDACIÓN BÁSICA DEL EMAIL
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['status'] = 'success'; 
        $response['message'] = 'Si tu correo electrónico está registrado, recibirás un enlace para restablecer tu contraseña en breve.';
        echo json_encode($response);
        exit();
    }

    // 1. Verificar si el correo existe en la base de datos
    try {
        $stmt = $conexion->prepare("SELECT id_usuario FROM usuario WHERE correo_electronico = ?");
        $stmt->bind_param("s", $email); 
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc(); 

        if ($user) {
            $id_usuario = $user['id_usuario'];

            // 2. Generar un token único y seguro
            $token = bin2hex(random_bytes(32)); 
            
            // 3. Establecer la fecha de expiración del token (ej. 1 hora a partir de ahora)
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); 

            // 4. Almacenar el token en la base de datos
            $stmt = $conexion->prepare("DELETE FROM password_resets WHERE id_usuario = ?");
            $stmt->bind_param("i", $id_usuario); 
            $stmt->execute();

            $stmt = $conexion->prepare("INSERT INTO password_resets (id_usuario, token, expires_at) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $id_usuario, $token, $expires_at); 
            $stmt->execute();

            // 5. Enviar el correo electrónico con PHPMailer
            $mail = new PHPMailer(true); // Pasar `true` habilita excepciones para manejar errores detallados

            try {
                // Configuración del servidor SMTP (¡AJUSTA ESTO CON TUS DATOS REALES!)
                // Esto es crucial para que los correos se envíen
                $mail->isSMTP();                             // Usar SMTP (protocolo de envío de correo)

                // --- HOST DE GMAIL ---
                // Para Gmail, el host SMTP es siempre este.
                $mail->Host       = 'smtp.gmail.com';        // <--- CAMBIAR AQUÍ si no es Gmail

                $mail->SMTPAuth   = true;                    // Habilitar autenticación SMTP (siempre true para Gmail)

                // --- TU CORREO DE GMAIL ---
                // Aquí va la dirección de correo electrónico que usas para enviar.
                $mail->Username   = 'iyasuoficial@gmail.com';    // <--- TU CORREO DE ENVÍO (ejemplo: pinguino@gmail.com)

                // --- TU CONTRASEÑA DE GMAIL O CONTRASEÑA DE APLICACIÓN ---
                // ¡¡IMPORTANTE: Lee la explicación abajo para Gmail!!
                $mail->Password   = 'hzrrihgekzmrcfrp';        // <--- TU CONTRASEÑA REAL (ejemplo: la contraseña de aplicación generada por Gmail)

                // --- TIPO DE ENCRIPTACIÓN Y PUERTO ---
                // Para Gmail, normalmente es SSL/TLS (SMTPS) en el puerto 465.
                // O TLS (STARTTLS) en el puerto 587.
                // Si usas PHPMailer::ENCRYPTION_SMTPS, el puerto es 465.
                // Si usas PHPMailer::ENCRYPTION_STARTTLS, el puerto es 587.
                // Ambas opciones son seguras. SMTPS es más común para Gmail.
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // O PHPMailer::ENCRYPTION_STARTTLS
                $mail->Port       = 465;                     // Puerto correspondiente a SMTPS (465) o STARTTLS (587)

                $mail->CharSet = 'UTF-8';                    // Para que se vean bien los caracteres especiales en el correo

                // --- REMITENTE DEL CORREO ---
                // Esta es la dirección y el nombre que aparecerán como "remitente" en el correo.
                // Es recomendable que sea el mismo Username que usas arriba.
                $mail->setFrom('iyasuoficial@gmail.com', 'Iyasu'); // <--- TU CORREO Y NOMBRE PARA EL REMITENTE
                
                // Destinatario del correo (este es el email del usuario que solicita el restablecimiento)
                // Esta línea NO la cambias, el valor viene del formulario.
                $mail->addAddress($email); 

                // Contenido del correo
                $mail->isHTML(true);                                  
                $mail->Subject = 'Restablecer Contraseña de tu cuenta Iyasu'; 

                $reset_link = "http://localhost/Iyasu-chat_corregido/VIEW/Iyasu17.php?token=" . $token; 

                $mail->Body = "
                    <html>
                    <head>
                        <title>Restablecer Contraseña</title>
                    </head>
                    <body>
                        <p>Hola,</p>
                        <p>Hemos recibido una solicitud para restablecer la contraseña de tu cuenta Iyasu.</p>
                        <p>Para restablecer tu contraseña, haz clic en el siguiente enlace:</p>
                        <p><a href='{$reset_link}'>Restablecer mi Contraseña</a></p>
                        <p>Este enlace expirará en 1 hora. Si no solicitaste un restablecimiento de contraseña, por favor, ignora este correo electrónico.</p>
                        <p>Gracias,</p>
                        <p>El Equipo de Iyasu</p>
                    </body>
                    </html>
                ";
                $mail->AltBody = "Hola,\n\nHemos recibido una solicitud para restablecer la contraseña de tu cuenta Iyasu.\n\nPara restablecer tu contraseña, haz clic en el siguiente enlace: {$reset_link}\n\nEste enlace expirará en 1 hora. Si no solicitaste un restablecimiento de contraseña, por favor, ignora este correo electrónico.\n\nGracias,\nEl Equipo de Iyasu";

                $mail->send();
                
                $response['status'] = 'success';
                $response['message'] = 'Si tu correo electrónico está registrado, recibirás un enlace para restablecer tu contraseña en breve.';

            } catch (Exception $e) {
                error_log("Error al enviar correo de restablecimiento: {$mail->ErrorInfo} [Email: {$email}]");
                $response['status'] = 'success'; 
                $response['message'] = 'Si tu correo electrónico está registrado, recibirás un enlace para restablecer tu contraseña en breve.';
            }
        } else {
            $response['status'] = 'success';
            $response['message'] = 'Si tu correo electrónico está registrado, recibirás un enlace para restablecer tu contraseña en breve.';
        }

    } catch (mysqli_sql_exception $e) { 
        error_log("Error de base de datos en solicitud de restablecimiento: " . $e->getMessage());
        $response['message'] = 'Error interno del servidor al procesar la solicitud.';
    } catch (Exception $e) { 
        error_log("Error inesperado en solicitud de restablecimiento: " . $e->getMessage());
        $response['message'] = 'Error inesperado del servidor.';
    }
} else {
    $response['message'] = 'Método de solicitud no permitido.';
}

echo json_encode($response);
?>