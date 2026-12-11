<?php
session_start();
include_once "conexion.php";

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

$id_profesional = $_SESSION['id_profesional'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    
    if ($action === 'guardar_recomendacion') {
        $id_cita = $data['id_cita'];
        $id_paciente = $data['id_paciente'];
        $recomendaciones = $data['recomendaciones'];

        try {
            // Verificar que la cita pertenece a este profesional y está completada
            $stmt = $conexion->prepare("
                SELECT id_cita FROM citas 
                WHERE id_cita = ? AND id_profesional = ? AND estado = 'completada'
            ");
            $stmt->bind_param("ii", $id_cita, $id_profesional);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                echo json_encode(['status' => 'error', 'message' => 'Cita no válida para agregar recomendaciones']);
                exit();
            }

            // Insertar o actualizar recomendaciones
            $stmt = $conexion->prepare("
                INSERT INTO recomendaciones_citas (id_cita, id_profesional, id_paciente, recomendaciones)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                recomendaciones = VALUES(recomendaciones),
                fecha_actualizacion = CURRENT_TIMESTAMP
            ");
            $stmt->bind_param("iiis", $id_cita, $id_profesional, $id_paciente, $recomendaciones);

            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Recomendaciones guardadas correctamente']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Error al guardar las recomendaciones']);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Obtener recomendaciones existentes para una cita
    $id_cita = $_GET['id_cita'] ?? null;
    
    if ($id_cita) {
        $stmt = $conexion->prepare("
            SELECT rc.*, p.nombres, p.apellidos 
            FROM recomendaciones_citas rc
            JOIN paciente p ON rc.id_paciente = p.id_usuario
            WHERE rc.id_cita = ? AND rc.id_profesional = ?
        ");
        $stmt->bind_param("ii", $id_cita, $id_profesional);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $recomendacion = $result->fetch_assoc();
            echo json_encode(['status' => 'success', 'data' => $recomendacion]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'No hay recomendaciones para esta cita']);
        }
    }
}
?>