<?php
session_start();
include_once "conexion.php";

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

$id_profesional = $_SESSION['id_profesional'];

try {
    $stmt = $conexion->prepare("
        SELECT c.id_cita, c.fecha, c.hora, c.estado,
               p.nombres as paciente_nombre, p.apellidos as paciente_apellido,
               p.id_usuario as id_paciente
        FROM citas c
        JOIN paciente p ON c.id_paciente = p.id_usuario
        WHERE c.id_profesional = ?
        ORDER BY c.fecha DESC, c.hora DESC
    ");
    $stmt->bind_param("i", $id_profesional);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $citas = [];
    while ($fila = $result->fetch_assoc()) {
        $citas[] = $fila;
    }
    
    echo json_encode(['status' => 'success', 'citas' => $citas]);
    
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>