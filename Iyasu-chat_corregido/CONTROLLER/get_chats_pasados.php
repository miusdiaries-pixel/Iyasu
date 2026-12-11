<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'Profesional no autenticado.']);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];
$chats = [];

if (isset($conexion) && $conexion instanceof mysqli) {
    // CAMBIO: Usar la nueva tabla 'mensajes_chat' y hacer JOIN con 'usuario' y 'paciente' para nombres.
    // Esto es un ejemplo, ajusta según la lógica de 'chat' que quieres implementar.
    // Aquí, estamos buscando mensajes donde el profesional es el emisor o el receptor.
    $stmt = $conexion->prepare("
        SELECT DISTINCT
            mc.id_mensaje,
            u_paciente.nickname AS nombre_paciente, -- Usamos el nickname del paciente como nombre del chat
            MAX(mc.fecha_hora) AS ultima_fecha,   -- Fecha del último mensaje en la conversación
            SUBSTRING(MAX(mc.mensaje), 1, 100) AS resumen -- Resumen del último mensaje (primeros 100 caracteres)
        FROM mensajes_chat mc
        JOIN usuario u_paciente ON (mc.id_emisor = u_paciente.id_usuario AND u_paciente.rol = 'paciente') OR (mc.id_receptor = u_paciente.id_usuario AND u_paciente.rol = 'paciente')
        WHERE (mc.id_emisor = ? AND mc.id_receptor IN (SELECT id_usuario FROM paciente))
           OR (mc.id_receptor = ? AND mc.id_emisor IN (SELECT id_usuario FROM paciente))
        GROUP BY u_paciente.id_usuario -- Agrupar por paciente para mostrar una entrada por conversación
        ORDER BY ultima_fecha DESC
    ");

    if ($stmt) {
        $stmt->bind_param("ii", $profesional_id, $profesional_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($fila = $result->fetch_assoc()) {
            $chats[] = $fila;
        }
        $stmt->close();
        echo json_encode(['status' => 'success', 'chats' => $chats]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al preparar la consulta de chats: ' . $conexion->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error: Conexión a la base de datos no disponible.']);
}
?>