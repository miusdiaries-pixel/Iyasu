<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'Profesional no autenticado.']);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];
$cita_id = $_POST['cita_id'] ?? null;

if (is_null($cita_id)) {
    echo json_encode(['status' => 'error', 'message' => 'ID de cita no proporcionado.']);
    exit();
}

if (isset($conexion) && $conexion instanceof mysqli) {
    // Actualizar el estado de la cita a 'confirmada'
    $stmt = $conexion->prepare("UPDATE citas SET estado = 'confirmada' WHERE id_cita = ? AND id_profesional = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $cita_id, $profesional_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['status' => 'success', 'message' => 'Cita confirmada exitosamente.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'No se encontró la cita o ya estaba confirmada.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al ejecutar la actualización: ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al preparar la consulta: ' . $conexion->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error: Conexión a la base de datos no disponible.']);
}
?>