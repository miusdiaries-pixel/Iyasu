<?php
// CONTROLLER/update_admin_perfil.php

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

require_once 'conexion.php';

$response = ['status' => 'error', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id_usuario = $data['id_usuario'] ?? '';
    $nombres = $data['nombres'] ?? '';
    $apellidos = $data['apellidos'] ?? '';
    $cargo = $data['cargo'] ?? '';

    // Validar que el ID coincida con el de la sesión
    if ($id_usuario != $_SESSION['admin']['id_usuario']) {
        echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
        exit();
    }

    try {
        // Actualizar datos en la tabla administrador
        $stmt = $conexion->prepare("UPDATE administrador SET nombres = ?, apellidos = ?, cargo = ? WHERE id_usuario = ?");
        $stmt->bind_param("sssi", $nombres, $apellidos, $cargo, $id_usuario);
        
        if ($stmt->execute()) {
            // ACTUALIZAR TAMBIÉN LOS DATOS EN LA SESIÓN CON UNA CONSULTA COMPLETA
            $stmt_sesion = $conexion->prepare("
                SELECT u.id_usuario, u.nickname, u.correo_electronico, u.estado, 
                       a.nombres, a.apellidos, a.cargo, u.foto_perfil_url
                FROM usuario u 
                JOIN administrador a ON u.id_usuario = a.id_usuario 
                WHERE u.id_usuario = ?
            ");
            $stmt_sesion->bind_param("i", $id_usuario);
            $stmt_sesion->execute();
            $result = $stmt_sesion->get_result();
            
            if ($admin_data = $result->fetch_assoc()) {
                $_SESSION['admin'] = array_merge($_SESSION['admin'], $admin_data);
            }
            $stmt_sesion->close();
            
            $response['status'] = 'success';
            $response['message'] = 'Perfil actualizado correctamente';
        } else {
            $response['message'] = 'Error al actualizar el perfil: ' . $stmt->error;
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $response['message'] = 'Error: ' . $e->getMessage();
    }
} else {
    $response['message'] = 'Método no permitido';
}

echo json_encode($response);
?>