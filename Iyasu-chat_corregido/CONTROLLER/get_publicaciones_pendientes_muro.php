<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'Profesional no autenticado.']);
    exit();
}

$publicaciones = [];

if (isset($conexion) && $conexion instanceof mysqli) {
    // Consulta para obtener publicaciones pendientes de PACIENTES
    $stmt = $conexion->prepare("
        SELECT 
            p.id_publicacion,
            p.contenido,
            p.fecha_publicacion,
            p.hora_publicacion,
            p.estado,
            CONCAT(pac.nombres, ' ', pac.apellidos) as nombre_autor,
            'paciente' as tipo_autor
        FROM publicacion p
        INNER JOIN paciente pac ON p.id_paciente_autor = pac.id_usuario
        WHERE p.estado = 'pendiente'
        
        UNION ALL
        
        -- También puedes incluir publicaciones de profesionales si lo deseas
        SELECT 
            p.id_publicacion,
            p.contenido,
            p.fecha_publicacion,
            p.hora_publicacion,
            p.estado,
            CONCAT(pro.nombres, ' ', pro.apellidos) as nombre_autor,
            'profesional' as tipo_autor
        FROM publicacion p
        INNER JOIN profesional pro ON p.id_profesional_autor = pro.id_usuario
        WHERE p.estado = 'pendiente'
        
        ORDER BY fecha_publicacion DESC, hora_publicacion DESC
    ");

    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($fila = $result->fetch_assoc()) {
            $publicaciones[] = $fila;
        }
        $stmt->close();
        echo json_encode(['status' => 'success', 'publicaciones' => $publicaciones]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al preparar la consulta de publicaciones: ' . $conexion->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error: Conexión a la base de datos no disponible.']);
}
?>