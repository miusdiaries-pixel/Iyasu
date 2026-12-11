<?php
// CONTROLLER/update_profesional_disponibilidad.php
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
$estado_disponibilidad = $_POST['estado'] ?? null; // 0 o 1

if (!isset($estado_disponibilidad) || !in_array($estado_disponibilidad, [0, 1])) {
    $response['message'] = 'Estado de disponibilidad no válido.';
    echo json_encode($response);
    exit();
}

if (!isset($conexion) || !$conexion instanceof mysqli) {
    $response['message'] = 'Error de conexión a la base de datos.';
    echo json_encode($response);
    exit();
}

try {
    $stmt = $conexion->prepare("UPDATE profesional SET esta_disponible_para_citas = ? WHERE id_usuario = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $estado_disponibilidad, $profesional_id);
        if ($stmt->execute()) {
            $response['status'] = 'success';
            $response['message'] = 'Disponibilidad actualizada correctamente.';
        } else {
            $response['message'] = 'Error al actualizar la disponibilidad: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Error al preparar la consulta: ' . $conexion->error;
    }
} catch (Exception $e) {
    error_log("Error en update_profesional_disponibilidad.php: " . $e->getMessage());
    $response['message'] = 'Error interno del servidor.';
}

echo json_encode($response);
// No cerrar $conexion aquí si se usa en otros scripts incluidos después.
?>