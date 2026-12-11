<?php
session_start();
require_once 'conexion.php'; // Asegúrate de que esta ruta sea correcta

header('Content-Type: application/json');

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'Profesional no autenticado.']);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];
$citasProximas = [];
$citasPendientes = [];
$citasCumplidas = [];

if (isset($conexion) && $conexion instanceof mysqli) {
// Función auxiliar para obtener citas por estado y fecha
function getCitasByStatus($conexion, $profesional_id, $estado, $fecha_condicion = null, $order = 'ASC') {
    $citas = [];
    $sql = "
        SELECT
            c.id_cita,
            pa.nombres,
            pa.apellidos,
            c.fecha,
            c.hora,
            c.estado
        FROM citas c
        JOIN paciente pa ON c.id_paciente = pa.id_usuario
        WHERE c.id_profesional = ? AND c.estado = ?";

    if ($fecha_condicion) {
        $sql .= " AND c.fecha " . $fecha_condicion;
    }
    $sql .= " ORDER BY c.fecha " . $order . ", c.hora " . $order;

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("is", $profesional_id, $estado);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($fila = $result->fetch_assoc()) {
            $fila['paciente'] = $fila['nombres'] . ' ' . $fila['apellidos'];
            $fila['fecha_hora'] = $fila['fecha'] . ' ' . $fila['hora'];
            unset($fila['nombres'], $fila['apellidos'], $fila['fecha'], $fila['hora']);
            $citas[] = $fila;
        }
        $stmt->close();
    } else {
        error_log("Error al preparar consulta de citas ($estado): " . $conexion->error);
    }
    return $citas;
}

    // Citas Próximas: Confirmadas y en el futuro (o el día actual)
    $citasProximas = getCitasByStatus($conexion, $profesional_id, 'confirmada', '>= CURDATE()');

    // Citas Pendientes: Solicitadas o Reprogramadas que aún no han pasado.
    // NOTA: Si la pestaña "Solicitudes de Citas Entrantes" ya muestra las 'solicitada',
    // podrías considerar no incluirlas aquí para evitar duplicidad.
    // Si las mantienes, asegúrate de que el frontend las muestre correctamente.
    $citasPendientesSolicitadas = getCitasByStatus($conexion, $profesional_id, 'solicitada', '>= CURDATE()');
    $citasPendientesReprogramadas = getCitasByStatus($conexion, $profesional_id, 'reprogramada', '>= CURDATE()');
    $citasPendientes = array_merge($citasPendientesSolicitadas, $citasPendientesReprogramadas);


    // Citas Cumplidas: Citas pasadas (o del día actual) y marcadas como 'completada'
    $citasCumplidas = getCitasByStatus($conexion, $profesional_id, 'completada', null, 'DESC');
    echo json_encode([
        'status' => 'success',
        'citasProximas' => $citasProximas,
        'citasPendientes' => $citasPendientes,
        'citasCumplidas' => $citasCumplidas
    ]);

} else {
    echo json_encode(['status' => 'error', 'message' => 'Error: Conexión a la base de datos no disponible.']);
}
?>