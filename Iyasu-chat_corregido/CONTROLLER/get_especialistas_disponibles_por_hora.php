<?php
// CONTROLLER/get_especialistas_disponibles_por_hora.php - VERSIÓN FINAL CORREGIDA (mysqli, sin descripcion_corta, con cargo)

// **IMPORTANTE:** Se asume que conexion.php existe en el mismo directorio
require_once __DIR__ . '/conexion.php'; 

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'Error desconocido al inicio del script.', 'data' => []];

try {
    // -----------------------------------------------------------
    // LECTURA DE DATOS DEL CUERPO JSON (POST)
    // -----------------------------------------------------------
    $data = json_decode(file_get_contents("php://input"), true);

    $fecha = $data['fecha'] ?? '';
    $hora = $data['hora'] ?? '';
    
    if (empty($fecha) || empty($hora)) {
        $response['message'] = 'Fecha u hora no proporcionada en el cuerpo de la solicitud.';
        echo json_encode($response);
        exit();
    }
    
    // -----------------------------------------------------------
    // VERIFICACIÓN DE CONEXIÓN (mysqli)
    // -----------------------------------------------------------
    if (!isset($conexion) || !$conexion instanceof mysqli || $conexion->connect_error) {
        $response['message'] = 'Error: La conexión a la base de datos (mysqli) no está disponible o falló.';
        echo json_encode($response);
        exit();
    }
    
    // 1. Determinar el día de la semana
    $dateTime = new DateTime($fecha);
    $diaSemanaNumerico = $dateTime->format('N'); 
    $diasSemana = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    $diaSemanaNombre = $diasSemana[$diaSemanaNumerico]; 

    // 2. Encontrar profesionales con disponibilidad
    $sql_disponibilidad = "
        SELECT 
            p.id_usuario, 
            p.nombres, 
            p.apellidos, 
            p.especialidad,
            p.cargo,                           -- <--- ¡AGREGADO CAMPO CARGO!
            u.foto_perfil_url AS foto_url      -- <--- Obtenemos la URL de la tabla usuario
        FROM profesional p
        JOIN disponibilidad_profesional dp ON p.id_usuario = dp.id_profesional
        JOIN usuario u ON p.id_usuario = u.id_usuario
        WHERE dp.dia_semana = ?
        AND p.esta_disponible_para_citas = 1
        AND u.estado = 'activo'
        AND ? >= dp.hora_inicio 
        AND ? < dp.hora_fin
        GROUP BY p.id_usuario, p.nombres, p.apellidos, p.especialidad, p.cargo, u.foto_perfil_url
    ";
    
    $stmt = $conexion->prepare($sql_disponibilidad);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta de disponibilidad: ' . $conexion->error);
    }

    $stmt->bind_param("sss", $diaSemanaNombre, $hora, $hora);
    $stmt->execute();
    $result = $stmt->get_result(); 
    
    $profesionalesDisponibles = [];
    while ($fila = $result->fetch_assoc()) {
        $profesionalesDisponibles[] = $fila;
    }
    $stmt->close(); 

    // 3. Filtrar citas existentes
    $profesionalesRealmenteDisponibles = [];
    foreach ($profesionalesDisponibles as $profesional) {
        $sql_citas = "
            SELECT COUNT(*) 
            FROM citas 
            WHERE id_profesional = ? AND fecha = ? AND hora = ?
            AND estado IN ('solicitada', 'confirmada') 
        ";
        
        $stmtCitaExistente = $conexion->prepare($sql_citas);
        
        if (!$stmtCitaExistente) {
             throw new Exception('Error al preparar la consulta de citas existentes: ' . $conexion->error);
        }

        $stmtCitaExistente->bind_param("iss", $profesional['id_usuario'], $fecha, $hora);
        $stmtCitaExistente->execute();
        $citasResult = $stmtCitaExistente->get_result();
        $citasEnSlot = $citasResult->fetch_row()[0]; 
        $stmtCitaExistente->close(); 
        
        if ($citasEnSlot == 0) {
            $profesionalesRealmenteDisponibles[] = $profesional;
        }
    }
    
    $response['status'] = 'success';
    $response['data'] = $profesionalesRealmenteDisponibles;
    $response['message'] = 'Consulta de especialistas completada.';
    echo json_encode($response);

} catch (Exception $e) {
    error_log("Error en get_especialistas_disponibles_por_hora.php: " . $e->getMessage());
    $response['message'] = 'Error del servidor: ' . $e->getMessage();
    echo json_encode($response);
}

if (isset($conexion) && $conexion instanceof mysqli && $conexion->ping()) {
    $conexion->close();
}

exit();
?>