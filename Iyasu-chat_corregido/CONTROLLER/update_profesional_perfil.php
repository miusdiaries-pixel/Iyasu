<?php
// CONTROLLER/update_profesional_perfil.php
session_start();
header('Content-Type: application/json');

require_once 'conexion.php'; // Asegúrate de que esta ruta sea correcta

$response = ['status' => 'error', 'message' => ''];

if (!isset($_SESSION['id_profesional'])) {
    $response['message'] = 'Acceso denegado. Profesional no logueado.';
    echo json_encode($response);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];
$telefono = $_POST['telefono'] ?? null;
$especialidad = $_POST['especialidad'] ?? null;

if (!isset($telefono) || !isset($especialidad)) {
    $response['message'] = 'Datos de perfil incompletos.';
    echo json_encode($response);
    exit();
}

if (!isset($conexion) || !$conexion instanceof mysqli) {
    $response['message'] = 'Error de conexión a la base de datos.';
    echo json_encode($response);
    exit();
}

try {
    $stmt = $conexion->prepare("UPDATE profesional SET telefono = ?, especialidad = ? WHERE id_usuario = ?");
    if ($stmt) {
        $stmt->bind_param("ssi", $telefono, $especialidad, $profesional_id);
        if ($stmt->execute()) {
            $response['status'] = 'success';
            $response['message'] = 'Perfil actualizado correctamente.';
        } else {
            $response['message'] = 'Error al actualizar el perfil: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Error al preparar la consulta de perfil: ' . $conexion->error;
    }
} catch (Exception $e) {
    error_log("Error en update_profesional_perfil.php: " . $e->getMessage());
    $response['message'] = 'Error interno del servidor.';
}

echo json_encode($response);
?>