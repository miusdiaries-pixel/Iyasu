<?php
session_start();
include_once "conexion.php";

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id_cita = $data['id_cita'] ?? null;
    $id_profesional = $_SESSION['id_profesional'];

    if (!$id_cita) {
        echo json_encode(['status' => 'error', 'message' => 'ID de cita no proporcionado']);
        exit();
    }

    try {
        // Verificar que la cita pertenece a este profesional
        $stmt = $conexion->prepare("
            SELECT id_cita FROM citas 
            WHERE id_cita = ? AND id_profesional = ? AND estado = 'confirmada'
        ");
        $stmt->bind_param("ii", $id_cita, $id_profesional);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Cita no encontrada o no autorizada']);
            exit();
        }

        // Actualizar estado a completada
        $stmt = $conexion->prepare("
            UPDATE citas SET estado = 'completada' 
            WHERE id_cita = ? AND id_profesional = ?
        ");
        $stmt->bind_param("ii", $id_cita, $id_profesional);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Cita marcada como completada']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al actualizar la cita']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
}
?>