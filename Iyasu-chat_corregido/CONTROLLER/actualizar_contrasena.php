<?php
// Habilitar la visualización de errores solo para desarrollo. Desactívalo en producción.
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Incluir el archivo de conexión a la base de datos
// Asegúrate de que la ruta sea correcta. Si este archivo está en CONTROLLER y conexion.php también,
// la ruta es simplemente el nombre del archivo.
require_once __DIR__ . '/conexion.php'; 

// Establecer el encabezado para que el navegador sepa que la respuesta es JSON
header('Content-Type: application/json');

// Inicializar la respuesta predeterminada
$response = ['status' => 'error', 'message' => ''];

// Verificar que la solicitud sea POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener los datos JSON de la solicitud
    $data = json_decode(file_get_contents('php://input'), true);

    $token = $data['token'] ?? '';
    $new_password = $data['new_password'] ?? '';

    // Validar que los datos no estén vacíos
    if (empty($token) || empty($new_password)) {
        $response['message'] = 'Token o nueva contraseña no proporcionados.';
        echo json_encode($response);
        exit();
    }

    // Validar longitud mínima de la contraseña (reforzando validación de JS)
    if (strlen($new_password) < 8) {
        $response['message'] = 'La contraseña debe tener al menos 8 caracteres.';
        echo json_encode($response);
        exit();
    }

    try {
        // 1. Validar el token: buscarlo en la tabla password_resets y verificar si no ha expirado
        $stmt = $conexion->prepare("SELECT id_usuario, expires_at FROM password_resets WHERE token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        $reset_request = $result->fetch_assoc();

        if ($reset_request) {
            $expires_at = strtotime($reset_request['expires_at']);
            $current_time = time();

            if ($current_time < $expires_at) {
                // Token válido y no expirado
                $id_usuario = $reset_request['id_usuario'];

                // 2. Hashear la nueva contraseña
                // ¡IMPORTANTE! NUNCA guardes contraseñas en texto plano.
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

                // 3. Actualizar la contraseña del usuario en la tabla 'usuario'
                $stmt = $conexion->prepare("UPDATE usuario SET contrasena = ? WHERE id_usuario = ?");
                $stmt->bind_param("si", $hashed_password, $id_usuario);
                
                if ($stmt->execute()) {
                    // 4. Eliminar el token de restablecimiento de la base de datos
                    // para que no pueda ser reutilizado.
                    $stmt_delete = $conexion->prepare("DELETE FROM password_resets WHERE token = ?");
                    $stmt_delete->bind_param("s", $token);
                    $stmt_delete->execute();

                    $response['status'] = 'success';
                    $response['message'] = 'Contraseña restablecida exitosamente. Redirigiendo a la página de inicio de sesión...';
                } else {
                    $response['message'] = 'Error al actualizar la contraseña.';
                    error_log("Error al actualizar contraseña en DB para usuario ID: {$id_usuario}. Error: {$stmt->error}");
                }

            } else {
                $response['message'] = 'El token de restablecimiento ha expirado. Por favor, solicita uno nuevo.';
                // Opcional: Eliminar el token expirado de la base de datos para limpiar
                $stmt_delete = $conexion->prepare("DELETE FROM password_resets WHERE token = ?");
                $stmt_delete->bind_param("s", $token);
                $stmt_delete->execute();
            }
        } else {
            $response['message'] = 'Token de restablecimiento inválido o ya utilizado.';
        }

    } catch (mysqli_sql_exception $e) {
        error_log("Error de base de datos en actualizar_contrasena.php: " . $e->getMessage());
        $response['message'] = 'Error interno del servidor.';
    } catch (Exception $e) {
        error_log("Error inesperado en actualizar_contrasena.php: " . $e->getMessage());
        $response['message'] = 'Error inesperado del servidor.';
    }
} else {
    $response['message'] = 'Método de solicitud no permitido.';
}

echo json_encode($response);
?>