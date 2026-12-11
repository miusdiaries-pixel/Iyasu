<?php
session_start();
header('Content-Type: application/json');
require_once 'conexion.php';

$response = ['status' => 'error', 'message' => ''];

if (!isset($_SESSION['id_profesional'])) {
    $response['message'] = 'Usuario no autenticado.';
    echo json_encode($response);
    exit();
}

$id_usuario = $_SESSION['id_profesional'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $current_password = $data['current_password'] ?? '';
    $new_password = $data['new_password'] ?? '';
    $confirm_password = $data['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $response['message'] = 'Todos los campos son obligatorios.';
        echo json_encode($response);
        exit();
    }

    if ($new_password !== $confirm_password) {
        $response['message'] = 'Las nuevas contraseñas no coinciden.';
        echo json_encode($response);
        exit();
    }

    if (strlen($new_password) < 8) {
        $response['message'] = 'La nueva contraseña debe tener al menos 8 caracteres.';
        echo json_encode($response);
        exit();
    }

    try {
        // Verificar contraseña actual
        $stmt = $conexion->prepare("SELECT contrasena FROM usuario WHERE id_usuario = ?");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (!$user || !password_verify($current_password, $user['contrasena'])) {
            $response['message'] = 'La contraseña actual es incorrecta.';
            echo json_encode($response);
            exit();
        }

        // Hashear nueva contraseña
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

        // Actualizar contraseña
        $stmt = $conexion->prepare("UPDATE usuario SET contrasena = ? WHERE id_usuario = ?");
        $stmt->bind_param("si", $hashed_password, $id_usuario);
        
        if ($stmt->execute()) {
            $response['status'] = 'success';
            $response['message'] = 'Contraseña actualizada exitosamente.';
        } else {
            $response['message'] = 'Error al actualizar la contraseña.';
        }

    } catch (Exception $e) {
        error_log("Error al cambiar contraseña: " . $e->getMessage());
        $response['message'] = 'Error interno del servidor.';
    }
} else {
    $response['message'] = 'Método no permitido.';
}

echo json_encode($response);
?>