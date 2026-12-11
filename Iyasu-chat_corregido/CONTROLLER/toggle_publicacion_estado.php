<?php
// toggle_publicacion_estado.php
header('Content-Type: application/json'); // ¡Esencial!
session_start();

require_once './conexion.php'; // Ajusta la ruta si es necesario

$response = [
    'status' => 'error',
    'message' => 'Solicitud inválida.'
];

// Aquí podrías añadir la verificación de seguridad para el rol de administrador si lo necesitas
/*
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    $response['message'] = 'Acceso denegado. No autorizado.';
    echo json_encode($response);
    exit;
}
*/

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (isset($data['id_publicacion']) && isset($data['estado'])) {
    $id_publicacion = $data['id_publicacion'];
    $nuevo_estado = $data['estado'];

    if (!in_array($nuevo_estado, ['activa', 'inactiva', 'pendiente'])) {
        $response['message'] = 'Estado inválido proporcionado.';
        echo json_encode($response);
        exit;
    }

    try {
        if (!isset($conexion) || $conexion->connect_error) {
            throw new Exception("La conexión a la base de datos no está disponible o es inválida.");
        }

        // Usando prepared statements con MySQLi para seguridad
        $stmt = $conexion->prepare("UPDATE publicacion SET estado = ? WHERE id_publicacion = ?");
        
        if ($stmt) {
            // 's' para string, 'i' para integer
            $stmt->bind_param('si', $nuevo_estado, $id_publicacion);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $response['status'] = 'success';
                    $response['message'] = 'Estado de publicación actualizado exitosamente a ' . $nuevo_estado . '.';
                } else {
                    $response['message'] = 'No se encontró la publicación o el estado ya era el mismo.';
                }
            } else {
                throw new Exception("Fallo al ejecutar la actualización: " . $stmt->error);
            }
            $stmt->close();
        } else {
            throw new Exception("Fallo al preparar la consulta: " . $conexion->error);
        }

    } catch (Exception $e) {
        $response['message'] = 'Error en la base de datos: ' . $e->getMessage();
        error_log('Error en toggle_publicacion_estado.php: ' . $e->getMessage());
    } finally {
        if (isset($conexion) && $conexion instanceof mysqli && !$conexion->connect_error) {
            $conexion->close();
        }
    }
}

echo json_encode($response);
exit;
?>