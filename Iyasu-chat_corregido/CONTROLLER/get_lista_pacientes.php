<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'Profesional no autenticado.']);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];
$pacientes = [];

if (isset($conexion) && $conexion instanceof mysqli) {
    $stmt = $conexion->prepare("
        SELECT DISTINCT
            p.id_usuario,
            p.nombres,
            p.apellidos,
            u.correo_electronico, -- ¡CORREGIDO! Obtenido de la tabla 'usuario' (u)
            p.telefono,
            p.fecha_nacimiento,
            p.edad,
            p.curso,
            p.jornada,
            p.domicilio,
            p.nombre_acudiente,
            p.telefono_acudiente
        FROM paciente p
        JOIN citas c ON p.id_usuario = c.id_paciente
        JOIN usuario u ON p.id_usuario = u.id_usuario -- ¡NUEVO JOIN para obtener el correo!
        WHERE c.id_profesional = ? AND c.estado = 'confirmada' -- Opcional: solo pacientes de citas confirmadas
        ORDER BY p.apellidos ASC, p.nombres ASC
    ");

    if ($stmt) {
        $stmt->bind_param("i", $profesional_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($fila = $result->fetch_assoc()) {
            $pacientes[] = $fila;
        }
        $stmt->close();
        echo json_encode(['status' => 'success', 'pacientes' => $pacientes]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al preparar la consulta de pacientes: ' . $conexion->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error: Conexión a la base de datos no disponible.']);
}
?>