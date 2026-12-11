<?php
// CONTROLLER/get_my_admin_profile.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

require_once 'conexion.php';

$response = ['status' => 'error', 'message' => ''];
$id_usuario = $_SESSION['admin']['id_usuario'];

try {
    $stmt = $conexion->prepare("
        SELECT u.id_usuario, u.nickname, u.correo_electronico, u.estado, u.foto_perfil_url,
               a.nombres, a.apellidos, a.cargo
        FROM usuario u 
        JOIN administrador a ON u.id_usuario = a.id_usuario 
        WHERE u.id_usuario = ?
    ");
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($admin_data = $result->fetch_assoc()) {
        // Actualizar la sesión con datos completos
        $_SESSION['admin'] = array_merge($_SESSION['admin'], $admin_data);
        
        $response['status'] = 'success';
        $response['data'] = $admin_data;
    } else {
        $response['message'] = 'No se encontraron datos del administrador';
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>