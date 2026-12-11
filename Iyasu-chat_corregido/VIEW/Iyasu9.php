<?php
// VIEW/verificar_cambio_email.php
// Este script maneja la verificación del token y el cambio final del correo electrónico.

// Configuración de errores para depuración (desactivar en producción)
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

// Incluir la conexión a la base de datos (ajusta la ruta según tu estructura)
// Asegúrate de que 'conexion.php' contenga la lógica de conexión a la BD ($conexion)
require_once '../CONTROLLER/conexion.php'; 

$mensaje_titulo = "Verificación de Cambio de Correo Electrónico";
$mensaje_detalle = "";
$clase_estado = "error";

// 1. Obtener el token de la URL
$token = $_GET['token'] ?? null;

if (!$token) {
    $mensaje_detalle = "⚠️ Enlace de verificación no válido. Falta el token.";
} else {
    try {
        $conexion->begin_transaction(); // Iniciar transacción

        // 2. Buscar el token en la tabla `email_changes`
        $stmt = $conexion->prepare("SELECT id_usuario, new_email, expires_at FROM email_changes WHERE token = ? AND expires_at > NOW()");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            // El token no existe o ha expirado
            $stmt->close();
            
            // Intentar buscar el token expirado para un mensaje más claro
            $stmt_expired = $conexion->prepare("SELECT id_usuario FROM email_changes WHERE token = ?");
            $stmt_expired->bind_param("s", $token);
            $stmt_expired->execute();
            $result_expired = $stmt_expired->get_result();
            $stmt_expired->close();

            if ($result_expired->num_rows > 0) {
                $mensaje_detalle = "❌ El enlace de verificación ha expirado. Por favor, solicita el cambio de correo de nuevo desde tu perfil.";
            } else {
                $mensaje_detalle = "⚠️ Token de verificación no encontrado o ya utilizado.";
            }
        } else {
            // 3. Token encontrado y válido: proceder con el cambio
            $fila = $result->fetch_assoc();
            $id_usuario = $fila['id_usuario'];
            $new_email = $fila['new_email'];
            $stmt->close();

            // 4. Actualizar el correo electrónico en la tabla `usuario`
            $stmt_update = $conexion->prepare("UPDATE usuario SET correo_electronico = ? WHERE id_usuario = ?");
            $stmt_update->bind_param("si", $new_email, $id_usuario);
            
            if ($stmt_update->execute()) {
                // 5. Eliminar el token de la tabla `email_changes` para que no pueda ser usado de nuevo
                $stmt_delete = $conexion->prepare("DELETE FROM email_changes WHERE id_usuario = ?");
                $stmt_delete->bind_param("i", $id_usuario);
                $stmt_delete->execute();
                $stmt_delete->close();
                
                $conexion->commit(); // Confirmar la transacción
                
                $clase_estado = "success";
                $mensaje_detalle = "✅ ¡Tu correo electrónico ha sido cambiado a {$new_email} con éxito! Ahora puedes iniciar sesión con tu nuevo correo.";
            } else {
                $conexion->rollback(); // Revertir si la actualización falló
                $mensaje_detalle = "❌ Error al actualizar el correo electrónico en la base de datos. Intenta de nuevo o contacta a soporte.";
            }
            $stmt_update->close();
        }

    } catch (Exception $e) {
        if ($conexion->in_transaction) {
            $conexion->rollback();
        }
        error_log("Error de BD en verificación de email: " . $e->getMessage());
        $mensaje_detalle = "❌ Error interno del servidor. Por favor, contacta a soporte.";
    }
}
$conexion->close();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $mensaje_titulo; ?></title>
    <link rel="stylesheet" href="../ASSETS/CSS/estilo9.css">
    <link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png" /> 
</head> 
<body>
    <div class="container-mensaje">
        <h1><?php echo $mensaje_titulo; ?></h1>
        <div class="<?php echo $clase_estado; ?>">
            <?php echo $mensaje_detalle; ?>
        </div>
        <a href="Iyasu6.php" class="btn-volver">Ir a Iniciar Sesión</a>
    </div>
</body>
</html>