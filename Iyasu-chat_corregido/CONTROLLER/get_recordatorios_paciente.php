<?php
// CONTROLLER/get_recordatorios_paciente.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php';

$response = ['status' => 'error', 'message' => '', 'data' => []];

if (!isset($_SESSION['id_paciente'])) {
    $response['message'] = 'Paciente no autenticado.';
    echo json_encode($response);
    exit();
}

$id_paciente = $_SESSION['id_paciente'];

// Consulta MEJORADA: Solo citas pendientes/confirmadas
$sql = "
    SELECT 
        c.id_cita,
        c.fecha, 
        c.hora,
        c.estado as estado_cita,
        p.nombres AS profesional_nombre,
        p.apellidos AS profesional_apellido,
        p.especialidad
    FROM citas c
    LEFT JOIN profesional p ON c.id_profesional = p.id_usuario
    WHERE c.id_paciente = ? 
    AND c.estado IN ('solicitada', 'confirmada', 'pendiente')
    ORDER BY c.fecha ASC, c.hora ASC
";

$stmt = $conexion->prepare($sql);

if (!$stmt) {
    $response['message'] = 'Error al preparar la consulta: ' . $conexion->error;
    echo json_encode($response);
    exit();
}

$stmt->bind_param("i", $id_paciente);
$stmt->execute();
$resultado = $stmt->get_result();

$recordatorios = [];
while ($fila = $resultado->fetch_assoc()) {
    $recordatorios[] = $fila;
}

if (count($recordatorios) > 0) {
    $response['status'] = 'success';
    $response['data'] = $recordatorios;
} else {
    $response['message'] = 'No se encontraron recordatorios.';
    $response['status'] = 'success';
}

echo json_encode($response);
$stmt->close();
?>