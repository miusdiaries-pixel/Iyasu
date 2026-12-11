<?php
session_start();
require_once 'conexion.php'; // Asegúrate de que esta ruta sea correcta

header('Content-Type: application/json');

// Verificar que el profesional esté autenticado
if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'Profesional no autenticado.']);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];

// Obtener datos del POST (ahora espera application/x-www-form-urlencoded)
$id_cita = isset($_POST['id_cita']) ? intval($_POST['id_cita']) : 0;
$accion = isset($_POST['accion']) ? $_POST['accion'] : ''; // 'confirmada' o 'cancelada'

if ($id_cita <= 0 || !in_array($accion, ['confirmada', 'cancelada'])) {
    echo json_encode(['status' => 'error', 'message' => 'Datos inválidos para la acción.']);
    exit();
}

$nuevo_estado = $accion; // Ya viene como 'confirmada' o 'cancelada'

if (empty($nuevo_estado)) {
    echo json_encode(['status' => 'error', 'message' => 'Acción no reconocida.']);
    exit();
}

if (isset($conexion) && $conexion instanceof mysqli) {
    // 1. Verificar que la cita pertenezca al profesional logeado antes de actualizar
    $stmt_check = $conexion->prepare("SELECT id_profesional FROM citas WHERE id_cita = ?");
    if ($stmt_check) {
        $stmt_check->bind_param("i", $id_cita);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($fila_check = $result_check->fetch_assoc()) {
            if ($fila_check['id_profesional'] != $_SESSION['id_profesional']) {
                echo json_encode(['status' => 'error', 'message' => 'No tienes permiso para modificar esta cita.']);
                $stmt_check->close();
                exit();
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Cita no encontrada.']);
            $stmt_check->close();
            exit();
        }
        $stmt_check->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al verificar la cita: ' . $conexion->error]);
        exit();
    }

    // 2. Actualizar el estado de la cita
    $stmt = $conexion->prepare("UPDATE citas SET estado = ? WHERE id_cita = ?");
    if ($stmt) {
        $stmt->bind_param("si", $nuevo_estado, $id_cita);
        if ($stmt->execute()) {
            // Asegurarse de que realmente se actualizó una fila
            if ($stmt->affected_rows > 0) {
                 // El texto de la acción es 'confirmada' o 'cancelada'
                 $accion_display = ($accion === 'confirmada') ? 'confirmada' : 'cancelada';
                 echo json_encode(['status' => 'success', 'message' => 'Cita ' . $accion_display . ' correctamente.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'La cita ya tiene ese estado o no se pudo modificar.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al actualizar la cita: ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al preparar la actualización: ' . $conexion->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error de conexión a la base de datos.']);
}
?>