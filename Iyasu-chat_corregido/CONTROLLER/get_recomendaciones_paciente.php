<?php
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

$sql = "
    SELECT 
        rc.id_recomendacion,
        rc.recomendaciones,
        rc.fecha_creacion,
        c.fecha as fecha_cita,
        c.hora as hora_cita,
        p.nombres as profesional_nombre,
        p.apellidos as profesional_apellido,
        p.especialidad
    FROM recomendaciones_citas rc
    INNER JOIN citas c ON rc.id_cita = c.id_cita
    INNER JOIN profesional p ON rc.id_profesional = p.id_usuario
    WHERE rc.id_paciente = ?
    ORDER BY rc.fecha_creacion DESC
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

$recomendaciones = [];
while ($fila = $resultado->fetch_assoc()) {
    $recomendaciones[] = $fila;
}

if (count($recomendaciones) > 0) {
    $response['status'] = 'success';
    $response['data'] = $recomendaciones;
} else {
    $response['message'] = 'No hay recomendaciones disponibles.';
    $response['status'] = 'success';
}

echo json_encode($response);
$stmt->close();
?>