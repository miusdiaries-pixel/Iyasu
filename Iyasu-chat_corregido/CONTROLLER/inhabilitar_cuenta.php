<?php
// CONTROLLER/inhabilitar_cuenta.php
session_start();
header('Content-Type: application/json');
require_once 'conexion.php'; // Incluye tu archivo de conexión a mysqli

$response = ['status' => 'error', 'message' => ''];

if (!isset($_SESSION['id_usuario'])) { // Inhabilitar afecta a la tabla usuario, usar id_usuario
    $response['message'] = 'Usuario no autenticado.';
    echo json_encode($response);
    exit();
}

$id_usuario = $_SESSION['id_usuario'];

$sql = "UPDATE usuario SET estado = 'inhabilitado' WHERE id_usuario = ?";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    $response['message'] = 'Error al preparar la consulta de inhabilitación: ' . $conexion->error;
    echo json_encode($response);
    $conexion->close();
    exit();
}

$stmt->bind_param("i", $id_usuario);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $response['status'] = 'success';
        $response['message'] = 'Cuenta inhabilitada correctamente.';
        // Opcional: destruir la sesión después de inhabilitar
        session_unset();
        session_destroy();
    } else {
        $response['message'] = 'La cuenta no pudo ser inhabilitada (ya estaba inhabilitada o no se encontró el usuario).';
    }
} else {
    $response['message'] = 'Error al inhabilitar la cuenta: ' . $stmt->error;
}

echo json_encode($response);

$stmt->close();
$conexion->close();
?>