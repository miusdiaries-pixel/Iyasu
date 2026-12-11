<?php
// Incluir el archivo de conexión a la base de datos
// Asegúrate de que la ruta sea correcta desde la perspectiva de Iyasu17.php
// Si conexion.php está en CONTROLLER, y Iyasu17.php en VIEW, necesitas subir un nivel y bajar a CONTROLLER.
require_once '../CONTROLLER/conexion.php'; 

// Inicializar un array para los mensajes (éxito o error)
$mensaje = '';
$mostrar_formulario = false; // Por defecto, no mostrar el formulario hasta que el token sea validado
$token = $_GET['token'] ?? ''; // Obtener el token de la URL

if (empty($token)) {
    $mensaje = 'Token de restablecimiento de contraseña no proporcionado.';
} else {
    try {
        // Preparar la consulta para buscar el token en la tabla password_resets
        $stmt = $conexion->prepare("SELECT id_usuario, expires_at FROM password_resets WHERE token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        $reset_request = $result->fetch_assoc();

        if ($reset_request) {
            // Token encontrado, ahora verificar si no ha expirado
            $expires_at = strtotime($reset_request['expires_at']);
            $current_time = time();

            if ($current_time < $expires_at) {
                // El token es válido y no ha expirado
                $mostrar_formulario = true;
                // Guardamos el id_usuario en una sesión o en un campo oculto si no queremos pasarlo por la URL
                // Por ahora, simplemente permitimos mostrar el formulario. El token es suficiente para la validación final.
            } else {
                $mensaje = 'El enlace de restablecimiento de contraseña ha expirado. Por favor, solicita uno nuevo.';
                // Opcional: eliminar el token expirado de la base de datos para limpiar
                $stmt = $conexion->prepare("DELETE FROM password_resets WHERE token = ?");
                $stmt->bind_param("s", $token);
                $stmt->execute();
            }
        } else {
            $mensaje = 'Token de restablecimiento de contraseña inválido o ya utilizado.';
        }

    } catch (mysqli_sql_exception $e) {
        error_log("Error de base de datos en reset_password.php: " . $e->getMessage());
        $mensaje = 'Error interno del servidor al verificar el token.';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - Iyasu</title>
    <link rel="stylesheet" href="../ASSETS/CSS/estilo17.css"> <link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png">
</head>
<body>
    <div class="reset-password-container">
        <img src="../ASSETS/IMG/Logo.png" alt="Logo Iyasu" class="logo">
        <h2>Restablecer Contraseña</h2>

        <?php if (!empty($mensaje)): ?>
            <p class="message error-message"><?php echo htmlspecialchars($mensaje); ?></p>
            <p class="back-link"><a href="Iyasu14.php">Volver a solicitar un nuevo enlace</a></p>
        <?php endif; ?>

        <?php if ($mostrar_formulario): ?>
            <form id="resetPasswordForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="form-group">
                    <label for="new_password">Nueva Contraseña:</label>
                    <input type="password" id="new_password" name="new_password" required minlength="8" placeholder="Mínimo 8 caracteres">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmar Contraseña:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Repite la nueva contraseña">
                </div>
                
                <button type="submit" id="btnRestablecer">Restablecer Contraseña</button>
                <p id="formMessage" class="message"></p>
            </form>
        <?php endif; ?>

    </div>

    <script src="../ASSETS/JS/script17.js"></script> </body>
</html>