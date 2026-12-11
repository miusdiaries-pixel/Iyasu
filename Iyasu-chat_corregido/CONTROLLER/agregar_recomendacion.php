<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php';

$response = ['status' => 'error', 'message' => ''];

if (!isset($_SESSION['id_profesional'])) {
    $response['message'] = 'Profesional no autenticado.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Método no permitido.';
    echo json_encode($response);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$id_cita = isset($data['id_cita']) ? intval($data['id_cita']) : 0;
$recomendaciones = isset($data['recomendaciones']) ? trim($data['recomendaciones']) : '';

if ($id_cita <= 0 || empty($recomendaciones)) {
    $response['message'] = 'Datos inválidos. ID de cita y recomendaciones son requeridos.';
    echo json_encode($response);
    exit();
}

// Validar longitud de recomendaciones
if (strlen($recomendaciones) > 5000) {
    $response['message'] = 'Las recomendaciones son demasiado largas. Máximo 5000 caracteres.';
    echo json_encode($response);
    exit();
}

try {
    // Verificar que la cita pertenezca al profesional y esté completada
    $sql_verificar = "SELECT id_paciente, id_profesional, estado FROM citas WHERE id_cita = ?";
    $stmt_verificar = $conexion->prepare($sql_verificar);
    $stmt_verificar->bind_param("i", $id_cita);
    $stmt_verificar->execute();
    $result_verificar = $stmt_verificar->get_result();

    if ($fila = $result_verificar->fetch_assoc()) {
        if ($fila['id_profesional'] != $_SESSION['id_profesional']) {
            $response['message'] = 'No tienes permiso para agregar recomendaciones a esta cita.';
            echo json_encode($response);
            exit();
        }
        
        if ($fila['estado'] !== 'completada') {
            $response['message'] = 'Solo puedes agregar recomendaciones a citas completadas.';
            echo json_encode($response);
            exit();
        }
        
        $id_paciente = $fila['id_paciente'];
    } else {
        $response['message'] = 'Cita no encontrada.';
        echo json_encode($response);
        exit();
    }

    // Insertar o actualizar recomendación
    $sql = "INSERT INTO recomendaciones_citas (id_cita, id_profesional, id_paciente, recomendaciones) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE recomendaciones = VALUES(recomendaciones), fecha_actualizacion = CURRENT_TIMESTAMP";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("iiis", $id_cita, $_SESSION['id_profesional'], $id_paciente, $recomendaciones);

    if ($stmt->execute()) {
        $response['status'] = 'success';
        $response['message'] = 'Recomendaciones guardadas correctamente.';
    } else {
        throw new Exception('Error al guardar las recomendaciones: ' . $stmt->error);
    }

    $stmt->close();
    $stmt_verificar->close();
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>