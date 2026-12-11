<?php
// FIX CRÍTICO: Asegurarse de que no haya salida inesperada antes del JSON y suprimir errores que causan el 500.
error_reporting(0);
ini_set('display_errors', 0);
session_start();
// Asegúrate de que '../conexion.php' NO imprima NADA, ni siquiera un espacio en blanco.
include_once('../conexion.php'); 

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => ''];

// Verificar que la conexión a la DB esté disponible
if (!isset($conexion) || !is_object($conexion) || !method_exists($conexion, 'ping') || !$conexion->ping()) {
    $response['message'] = 'Error de conexión con la base de datos. Verifica conexion.php.';
    echo json_encode($response);
    exit;
}

if (!isset($_SESSION['invitado']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Acceso no autorizado o datos incompletos.';
    echo json_encode($response);
    exit;
}

$miId = $_SESSION['invitado']['id_invitado'];
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['tipo']) || !isset($input['id_pareja'])) {
    $response['message'] = 'Faltan parámetros en la solicitud.';
    echo json_encode($response);
    exit;
}

$parejaId = $input['id_pareja'];
$tipoAccion = $input['tipo'];
$tipoAccionDB = $tipoAccion; // Puede ser 'skip', 'bloqueo', 'reporte'

if (!in_array($tipoAccion, ['skip', 'block', 'report'])) {
    $response['message'] = 'Tipo de acción no válida.';
    echo json_encode($response);
    exit;
}

// Mapear 'block' a 'bloqueo' y 'report' a 'reporte' para el ENUM de la BD
if ($tipoAccion === 'block') {
    $tipoAccionDB = 'bloqueo';
} elseif ($tipoAccion === 'report') {
    $tipoAccionDB = 'reporte';
}

// 1. Iniciar Transacción
try {
    $conexion->begin_transaction();

    // 2. Desvincular mutuamente a los invitados de la tabla 'invitado'
    $sql_desvincular = "UPDATE invitado SET id_pareja = NULL WHERE id_invitado IN (?, ?)";
    $stmt_desvincular = $conexion->prepare($sql_desvincular);
    $stmt_desvincular->bind_param("ii", $miId, $parejaId);
    $stmt_desvincular->execute();
    $stmt_desvincular->close();

    // 3. Registrar la acción en la tabla 'bloqueos_reportes' (o 'skip')
    // ⭐⭐ CORRECCIÓN PRINCIPAL: Insertar/actualizar con motivo y descripción para reportes ⭐⭐
    if ($tipoAccion === 'report') {
        // Para reportes: Insertar con motivo y descripción
        $motivo = $input['reason'] ?? 'No especificado';
        $descripcion = $input['otherReason'] ?? 'Sin descripción adicional';
        $motivo_final = ($motivo === 'otro' && !empty($descripcion)) ? "Otro: {$descripcion}" : $motivo;
        
        $sql_bloqueo = "INSERT INTO bloqueos_reportes 
                        (id_usuario_origen, id_usuario_destino, tipo_accion, motivo_reporte, descripcion_reporte, fecha_accion) 
                        VALUES (?, ?, ?, ?, ?, NOW()) 
                        ON DUPLICATE KEY UPDATE 
                        motivo_reporte = VALUES(motivo_reporte), 
                        descripcion_reporte = VALUES(descripcion_reporte), 
                        fecha_accion = NOW()";
        $stmt_bloqueo = $conexion->prepare($sql_bloqueo);
        $stmt_bloqueo->bind_param("iisss", $miId, $parejaId, $tipoAccionDB, $motivo_final, $descripcion);
    } else {
        // Para bloqueo y skip: Insertar sin motivo y descripción
        $sql_bloqueo = "INSERT INTO bloqueos_reportes 
                        (id_usuario_origen, id_usuario_destino, tipo_accion, fecha_accion) 
                        VALUES (?, ?, ?, NOW()) 
                        ON DUPLICATE KEY UPDATE fecha_accion = NOW()";
        $stmt_bloqueo = $conexion->prepare($sql_bloqueo);
        $stmt_bloqueo->bind_param("iis", $miId, $parejaId, $tipoAccionDB);
    }
    
    $stmt_bloqueo->execute();
    $stmt_bloqueo->close();

    // 4. Lógica de Reporte Adicional (para la tabla 'reporte')
    if ($tipoAccion === 'report') {
        
        // ⭐⭐ FIX PRINCIPAL: Leer 'reason' y 'otherReason' del JSON ⭐⭐
        $motivo = $input['reason'] ?? 'No especificado (Error al recibir tipo)';
        // Si el motivo es 'otro', se usa la descripción, si no, se deja la descripción adicional como vacía
        $descripcion = $input['otherReason'] ?? 'Sin descripción adicional';
        // Si el motivo seleccionado es 'otro', usamos la descripción como motivo principal
        $motivo_final = ($motivo === 'otro' && !empty($descripcion)) ? "Otro: {$descripcion}" : $motivo;
        
        // PASO 4.1: Obtener los detalles del invitado REPORTADO antes de que pueda ser eliminado
        $stmt_get_invitado = $conexion->prepare("SELECT nickname, personaje, edad FROM invitado WHERE id_invitado = ?");
        $stmt_get_invitado->bind_param("i", $parejaId);
        $stmt_get_invitado->execute();
        $invitado_data = $stmt_get_invitado->get_result()->fetch_assoc();
        $stmt_get_invitado->close();

        // Guardar valores históricos, si el invitado ya se eliminó, usar valores por defecto.
        $invitado_nickname = $invitado_data['nickname'] ?? 'USUARIO ELIMINADO';
        $invitado_personaje = $invitado_data['personaje'] ?? 'Desconocido';
        $invitado_edad = $invitado_data['edad'] ?? 0;

        // PASO 4.2: Insertar en la tabla 'reporte' con los detalles históricos
        $sql_reporte = "INSERT INTO reporte (
                            id_invitado, 
                            invitado_nickname_hist, 
                            invitado_personaje_hist, 
                            invitado_edad_hist, 
                            tipo_reporte, 
                            descripcion, 
                            estado
                        ) 
                        VALUES (?, ?, ?, ?, ?, ?, 'pendiente')";
        
        $stmt_reporte = $conexion->prepare($sql_reporte);
        // Tipos de datos: i (id_invitado) s (nickname) s (personaje) i (edad) s (tipo_reporte) s (descripcion)
        $stmt_reporte->bind_param(
            "ississ", 
            $parejaId, 
            $invitado_nickname, 
            $invitado_personaje, 
            $invitado_edad, 
            $motivo_final, // Usamos motivo_final como tipo de reporte
            $descripcion   // Usamos la descripción para el campo 'descripcion'
        ); 
        
        if (!$stmt_reporte->execute()) {
            // Se registra como advertencia, para no abortar la desvinculación
            error_log("ADVERTENCIA: Error al insertar en tabla 'reporte': " . $stmt_reporte->error);
        }
        $stmt_reporte->close();
    }
    // *** FIN DE LÓGICA DE REPORTE ***

    // 5. Commit de la transacción
    $conexion->commit(); 
    
    // 6. Limpiar la pareja de la sesión del usuario actual
    $_SESSION['invitado']['id_pareja'] = null;

    $response['status'] = 'success';
    $response['message'] = 'Acción de ' . $tipoAccionDB . ' registrada con éxito.';
    
} catch (Exception $e) {
    if (isset($conexion) && is_object($conexion) && method_exists($conexion, 'rollback')) {
        $conexion->rollback(); 
    }
    error_log('FATAL ERROR en gestionar_bloqueo_reporte.php: ' . $e->getMessage()); 
    $response['message'] = 'Error interno del servidor al procesar la solicitud.';
}

echo json_encode($response);
exit;

?>