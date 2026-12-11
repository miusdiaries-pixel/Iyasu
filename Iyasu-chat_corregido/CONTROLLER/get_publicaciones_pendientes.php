<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'Profesional no autenticado.']);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];
$publicaciones = [];

if (isset($conexion) && $conexion instanceof mysqli) {
    // CAMBIO A 'publicacion' (singular) y nombres de columnas de tu BD
    $stmt = $conexion->prepare("
        SELECT
            id_publicacion,
            contenido AS titulo_publicacion,    -- 'contenido' es lo más parecido a un título
            fecha_publicacion,
            estado                             -- 'estado' es tu columna de estado
        FROM publicacion                       -- TABLA 'publicacion'
        WHERE id_profesional_autor = ? AND estado = 'pendiente'
        ORDER BY fecha_publicacion DESC
    ");

    if ($stmt) {
        $stmt->bind_param("i", $profesional_id);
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