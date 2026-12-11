<?php
// CONTROLLER/get_citas_paciente.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php';

$response = ['status' => 'error', 'message' => '', 'data' => []];

if (!isset($_SESSION['id_usuario'])) {
    $response['message'] = 'Usuario no autenticado.';
    echo json_encode($response);
    exit();
}

$id_paciente_sesion = $_SESSION['id_usuario'];

// Consulta mejorada para obtener citas con estado
$sql = "
    SELECT 
        c.id_cita,
        c.fecha,
        c.hora,
        c.id_profesional,
        c.estado,
        p.nombres AS profesional_nombre,
        p.apellidos AS profesional_apellido,
        p.especialidad
    FROM citas c
    INNER JOIN profesional p ON c.id_profesional = p.id_usuario
    WHERE c.id_paciente = ? 
    ORDER BY c.fecha DESC, c.hora DESC
";

if (!isset($conexion) || !$conexion instanceof mysqli) {
    $response['message'] = 'Error de conexión a la base de datos.';
    echo json_encode($response);
    exit();
}

$stmt = $conexion->prepare($sql);

if (!$stmt) {
    $response['message'] = 'Error al preparar la consulta: ' . $conexion->error;
    echo json_encode($response);
    exit();
}

$stmt->bind_param("i", $id_paciente_sesion);
$stmt->execute();
$resultado = $stmt->get_result();

$citas = [];
while ($fila = $resultado->fetch_assoc()) {
    $citas[] = $fila;
}

if (count($citas) > 0) {
    $response['status'] = 'success';
    $response['data'] = $citas;
} else {
    $response['message'] = 'No se encontraron citas.';
}

echo json_encode($response);
$stmt->close();
?>