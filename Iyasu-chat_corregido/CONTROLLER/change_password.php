<?php
session_start();
require_once 'conexion.php'; 

header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Solicitud inválida.'];

// 1. Verificar sesión
if (!isset($_SESSION['id_paciente'])) {
    $response['message'] = 'Acceso denegado. El usuario no ha iniciado sesión.';
    http_response_code(401); // Unauthorized
    echo json_encode($response);
    exit();
}

$id_paciente = $_SESSION['id_paciente'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $current_password = $data['current_password'] ?? '';
    $new_password = $data['new_password'] ?? '';

    if (empty($current_password) || empty($new_password)) {
        $response['message'] = 'Todos los campos de contraseña son obligatorios.';
        echo json_encode($response);
        exit();
    }
    
    // Asumo que tu backend usa la tabla 'usuario' y almacena la contraseña hasheada
    try {
        // 2. Obtener el hash de la contraseña actual
        $stmt = $conexion->prepare("SELECT contrasena FROM usuario WHERE id_usuario = ?");
        $stmt->bind_param("i", $id_paciente);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $response['message'] = 'Usuario no encontrado.';
            echo json_encode($response);
            exit();
        }

        $usuario = $result->fetch_assoc();
        $hash_actual = $usuario['contrasena'];

        // 3. Verificar la contraseña actual
        if (!password_verify($current_password, $hash_actual)) {
            $response['message'] = 'La contraseña actual es incorrecta.';
            echo json_encode($response);
            exit();
        }
        
        // 4. Hashear y actualizar la nueva contraseña
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt_update = $conexion->prepare("UPDATE usuario SET contrasena = ? WHERE id_usuario = ?");
        $stmt_update->bind_param("si", $new_hash, $id_paciente);
        
        if ($stmt_update->execute()) {
            $response['status'] = 'success';
            $response['message'] = 'Contraseña actualizada con éxito.';
        } else {
            $response['message'] = 'Error al guardar la nueva contraseña en la base de datos.';
        }

    } catch (mysqli_sql_exception $e) {
        error_log("Error de base de datos en cambio de contraseña: " . $e->getMessage());
        $response['message'] = 'Error interno del servidor.';
    }
}

echo json_encode($response);
?>