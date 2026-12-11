<?php
// CONTROLLER/get_horas_disponibles.php - VERSIÓN COMBINADA

require_once 'conexion.php'; 

header('Content-Type: application/json');
// Leer el cuerpo de la solicitud JSON
$data = json_decode(file_get_contents("php://input"), true);

// Obtener la fecha del arreglo decodificado
$fechaSeleccionada = $data['fecha'] ?? '';

$response = ['status' => 'error', 'message' => '', 'data' => []];

if (empty($fechaSeleccionada)) {
    $response['message'] = 'Fecha no proporcionada.';
    echo json_encode($response);
    exit();
}

if (!isset($conexion) || !$conexion instanceof mysqli) {
    $response['message'] = 'Error: La conexión a la base de datos no está disponible.';
    echo json_encode($response);
    exit();
}

try {
    // 1. Obtener el nombre del día de la semana
    // 1 (lunes) a 7 (domingo)
    $diaSemanaNumerico = date('N', strtotime($fechaSeleccionada)); 
    // ¡Asegúrate de que los acentos coincidan con tu BD!
    $dias = ['1' => 'Lunes', '2' => 'Martes', '3' => 'Miércoles', '4' => 'Jueves', '5' => 'Viernes', '6' => 'Sábado', '7' => 'Domingo'];
    $nombreDiaSemana = $dias[$diaSemanaNumerico];

    // 2. Obtener TODOS los bloques de disponibilidad para ese día
    $horariosDisponiblesConfig = [];
    // Unir disponibilidad_profesional con profesional para filtrar por profesionales ACTIVO y DISPONIBLE.
    $stmtHorarios = $conexion->prepare("
        SELECT 
            dp.hora_inicio, 
            dp.hora_fin 
        FROM disponibilidad_profesional dp
        JOIN profesional p ON dp.id_profesional = p.id_usuario
        WHERE dp.dia_semana = ? 
        AND p.esta_disponible_para_citas = 1
        ORDER BY dp.hora_inicio
    ");
    
    if ($stmtHorarios) {
        $stmtHorarios->bind_param("s", $nombreDiaSemana);
        $stmtHorarios->execute();
        $resultHorarios = $stmtHorarios->get_result();
        while ($fila = $resultHorarios->fetch_assoc()) {
            $horariosDisponiblesConfig[] = $fila;
        }
        $stmtHorarios->close();
    } else {
        error_log("Error al preparar consulta de horarios: " . $conexion->error);
        $response['message'] = 'Error interno al cargar horarios.';
        echo json_encode($response);
        exit();
    }

    if (empty($horariosDisponiblesConfig)) {
        $response['message'] = 'No hay especialistas disponibles para agendar este día.';
        echo json_encode($response);
        exit();
    }

    $intervaloMinutos = 30; // Duración de las citas, 30 minutos

    $horasDisponiblesFinal = [];
    
    // Obtener la fecha y hora actual del servidor
    $now = new DateTime();
    $hoy = $now->format('Y-m-d');
    $horaActualServidor = $now->format('H:i:s');

    // 3. Generar todos los slots únicos a partir de los rangos combinados
    foreach ($horariosDisponiblesConfig as $bloque) {
        $horaActualBloque = strtotime($bloque['hora_inicio']);
        $horaFinBloque = strtotime($bloque['hora_fin']);

        while ($horaActualBloque < $horaFinBloque) { 
            $horaFormato = date('H:i:s', $horaActualBloque);
            
            // Comprobar si la hora ya pasó si la fecha seleccionada es HOY
            if ($fechaSeleccionada === $hoy && $horaFormato < $horaActualServidor) {
                // Si ya pasó, avanza al siguiente slot y salta la hora actual
                $horaActualBloque = strtotime("+$intervaloMinutos minutes", $horaActualBloque);
                continue; 
            }

            // Si la hora es válida (no ha pasado hoy), la añade.
            $horasDisponiblesFinal[] = date('H:i', $horaActualBloque); 
            
            // Avanza al siguiente slot
            $horaActualBloque = strtotime("+$intervaloMinutos minutes", $horaActualBloque);
        }
    }

    $response['status'] = 'success';
    // Eliminar duplicados y reindexar. 
    // (Ej: Si dos profes tienen 9:00, solo la mostramos una vez)
    $response['data'] = array_values(array_unique($horasDisponiblesFinal)); 
    sort($response['data']); // Ordenar las horas
    echo json_encode($response);

} catch (Exception $e) {
    error_log("Error general en get_horas_disponibles.php: " . $e->getMessage());
    $response['message'] = 'Error interno del servidor: ' . $e->getMessage();
    echo json_encode($response);
}
?>