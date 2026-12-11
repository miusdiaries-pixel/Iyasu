<?php
// CONTROLLER/manage_profesional_horarios.php
session_start();
header('Content-Type: application/json');

require_once 'conexion.php'; // Asegúrate de que esta ruta sea correcta

$response = ['status' => 'error', 'message' => '', 'horarios_actualizados' => []];

if (!isset($_SESSION['id_profesional'])) {
    $response['message'] = 'Acceso denegado. Profesional no logueado.';
    echo json_encode($response);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];
$action = $_POST['action'] ?? ''; // 'add' o 'delete'

if (!isset($conexion) || !$conexion instanceof mysqli) {
    $response['message'] = 'Error de conexión a la base de datos.';
    echo json_encode($response);
    exit();
}

/**
 * Función para obtener los horarios de disponibilidad del profesional.
 * @param mysqli $conexion La conexión a la base de datos.
 * @param int $profesional_id El ID del profesional.
 * @return array Lista de horarios.
 */
function getHorariosActualizados($conexion, $profesional_id) {
    $horarios = [];
    // Ordena por día de la semana y luego por hora de inicio
    $stmt = $conexion->prepare("SELECT dia_semana, hora_inicio, hora_fin FROM disponibilidad_profesional WHERE id_profesional = ? ORDER BY FIELD(dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), hora_inicio");
    if ($stmt) {
        $stmt->bind_param("i", $profesional_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $horarios[] = $row;
        }
        $stmt->close();
    }
    return $horarios;
}

try {
    if ($action === 'add') {
        $dia_semana = $_POST['dia_semana'] ?? '';
        $hora_inicio = $_POST['hora_inicio'] ?? '';
        $hora_fin = $_POST['hora_fin'] ?? '';

        if (empty($dia_semana) || empty($hora_inicio) || empty($hora_fin)) {
            $response['message'] = 'Faltan datos para agregar el horario.';
            echo json_encode($response);
            exit();
        }

        // Validación: que la hora de inicio sea anterior a la de fin
        if (strtotime($hora_inicio) >= strtotime($hora_fin)) {
            $response['message'] = 'La hora de inicio debe ser anterior a la hora de fin.';
            echo json_encode($response);
            exit();
        }

        // Inserción en la base de datos
        $stmt = $conexion->prepare("INSERT INTO disponibilidad_profesional (id_profesional, dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isss", $profesional_id, $dia_semana, $hora_inicio, $hora_fin);
            
            if ($stmt->execute()) {
                $response['status'] = 'success';
                $response['message'] = 'Horario agregado correctamente para el día ' . htmlspecialchars($dia_semana) . '.';
                $response['horarios_actualizados'] = getHorariosActualizados($conexion, $profesional_id);
            } else {
                // *** Manejo de errores mejorado ***
                if ($conexion->errno == 1062) { // Código de error para entrada duplicada (UNIQUE constraint)
                    $response['message'] = 'Este horario ya existe para el día ' . htmlspecialchars($dia_semana) . ' con ese rango de horas.';
                } else {
                    // Si el error 1062 ocurre en una tabla vacía, el problema es de tipo de dato (ENUM o TIME).
                    $response['message'] = 'Error al ejecutar la consulta: ' . $stmt->error . ' (Código: ' . $conexion->errno . '). Asegúrate que el día y las horas tienen el formato correcto.';
                    error_log("Error de BD al agregar horario (ID $profesional_id): " . $stmt->error . " | Data: Dia=$dia_semana, Inicio=$hora_inicio");
                }
            }
            $stmt->close();
        } else {
            $response['message'] = 'Error al preparar la consulta de adición: ' . $conexion->error;
        }

    } elseif ($action === 'delete') {
        $dia_semana = $_POST['dia_semana'] ?? '';
        $hora_inicio = $_POST['hora_inicio'] ?? '';
        $hora_fin = $_POST['hora_fin'] ?? '';

        if (empty($dia_semana) || empty($hora_inicio) || empty($hora_fin)) {
            $response['message'] = 'Faltan datos para eliminar el horario.';
            echo json_encode($response);
            exit();
        }

        $stmt = $conexion->prepare("DELETE FROM disponibilidad_profesional WHERE id_profesional = ? AND dia_semana = ? AND hora_inicio = ? AND hora_fin = ?");
        if ($stmt) {
            $stmt->bind_param("isss", $profesional_id, $dia_semana, $hora_inicio, $hora_fin);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $response['status'] = 'success';
                    $response['message'] = 'Horario eliminado correctamente.';
                    $response['horarios_actualizados'] = getHorariosActualizados($conexion, $profesional_id);
                } else {
                    $response['message'] = 'El horario especificado no fue encontrado.';
                }
            } else {
                $response['message'] = 'Error al eliminar el horario: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $response['message'] = 'Error al preparar la consulta de eliminación: ' . $conexion->error;
        }
    } else {
        $response['message'] = 'Acción no válida.';
    }

} catch (Exception $e) {
    error_log("Excepción en manage_profesional_horarios.php: " . $e->getMessage());
    $response['message'] = 'Error interno del servidor: ' . $e->getMessage();
}

echo json_encode($response);
?>