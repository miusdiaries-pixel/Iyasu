<?php
session_start();
header('Content-Type: application/json');

require_once 'conexion.php';

$response = ['status' => 'error', 'foto_url' => ''];

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode($response);
    exit();
}

$id_profesional = $_SESSION['id_profesional'];

try {
    $stmt = $conexion->prepare("SELECT foto_perfil_url FROM usuario WHERE id_usuario = ?");
    $stmt->bind_param("i", $id_profesional);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($fila = $result->fetch_assoc()) {
        $response['status'] = 'success';
        $response['foto_url'] = $fila['foto_perfil_url'];
    }
} catch (Exception $e) {
    error_log("Error en get_foto_perfil.php: " . $e->getMessage());
}

echo json_encode($response);
?>