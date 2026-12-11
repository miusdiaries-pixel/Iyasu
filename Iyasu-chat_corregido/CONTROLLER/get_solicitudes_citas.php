<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'Profesional no autenticado.']);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];
$solicitudes = [];

if (isset($conexion) && $conexion instanceof mysqli) {
    // CORRECCIÓN: Filtrar por estado 'solicitada' y asegurar un ORDER BY
    $stmt = $conexion->prepare("
        SELECT
            c.id_cita,
            pa.nombres,
            pa.apellidos,
            c.fecha,
            c.hora,
            c.estado, 
            a.titulo_cita AS motivo 
        FROM citas c
        JOIN paciente pa ON c.id_paciente = pa.id_usuario
        LEFT JOIN agenda a ON c.id_cita = a.id_cita 
        WHERE c.id_profesional = ? AND c.estado = 'solicitada' -- ¡AQUÍ ESTÁ LA CLAVE!
        ORDER BY c.fecha ASC, c.hora ASC
    ");

    if ($stmt) {
        $stmt->bind_param("i", $profesional_id);
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            
            while ($fila = $result->fetch_assoc()) {
                // Preparar los datos para el JS (como espera script10.js)
                $fila['nombre_completo'] = $fila['nombres'] . ' ' . $fila['apellidos'];
                $fila['fecha_hora'] = $fila['fecha'] . ' ' . $fila['hora'];
                $fila['motivo'] = $fila['motivo'] ?? 'Consulta general'; // Valor por defecto
                
                // Limpiar campos que ya se combinaron
                unset($fila['nombres'], $fila['apellidos'], $fila['fecha'], $fila['hora'], $fila['estado']);
                
                $solicitudes[] = $fila;
            }
            $stmt->close();
            echo json_encode(['status' => 'success', 'solicitudes' => $solicitudes]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al ejecutar la consulta: ' . $stmt->error]);
            $stmt->close();
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al preparar la consulta: ' . $conexion->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error de conexión a la base de datos.']);
}
?>