<?php
session_start();
include_once('../conexion.php');
header('Content-Type: application/json');

error_log("=== BÚSQUEDA INICIADA ===");

if (!isset($_SESSION['invitado'])) {
    error_log("ERROR: No hay sesión de invitado");
    echo json_encode(['status' => 'error', 'message' => 'Sesión no válida.']);
    exit;
}

$miId = $_SESSION['invitado']['id_invitado'];
$miEdad = $_SESSION['invitado']['edad'];

// ⚠️ Se define el rango de edad permitido (ej: +/- 2 años)
$edadMinima = max(13, $miEdad - 2); // Mínimo absoluto 13
$edadMaxima = min(99, $miEdad + 2); // Máximo absoluto 99

error_log("Usuario: $miId, Edad: $miEdad. Rango de búsqueda: [$edadMinima - $edadMaxima]");

// VERIFICAR SI YA TIENE PAREJA
$stmt_check = $conexion->prepare("SELECT id_pareja FROM invitado WHERE id_invitado = ?");
$stmt_check->bind_param("i", $miId);
$stmt_check->execute();
$miEstadoActual = $stmt_check->get_result()->fetch_assoc();
$stmt_check->close();

error_log("ID Pareja actual: " . ($miEstadoActual['id_pareja'] ?? 'NULL'));

if ($miEstadoActual['id_pareja'] !== null) {
    error_log("YA TIENE PAREJA: " . $miEstadoActual['id_pareja']);
    
    // *** FIX 1: Actualizar la sesión si el ID de pareja fue encontrado en la DB (Sincronización) ***
    $_SESSION['invitado']['id_pareja'] = $miEstadoActual['id_pareja'];
    
    // Obtener datos de la pareja existente
    $stmt_pareja = $conexion->prepare("SELECT id_invitado, personaje, nickname, id_pareja FROM invitado WHERE id_invitado = ?");
    $stmt_pareja->bind_param("i", $miEstadoActual['id_pareja']);
    $stmt_pareja->execute();
    $pareja = $stmt_pareja->get_result()->fetch_assoc();
    $stmt_pareja->close();
    
    // Verificar si la pareja es válida antes de devolverla
    if ($pareja) {
        echo json_encode([
            'status' => 'success', 
            'pareja' => $pareja
        ]);
        exit;
    }
    // Si la pareja no existe (fue eliminada por limpieza)
    // Se deja que el código de abajo intente buscar una nueva.
}

try {
    // *** FIX 2: Consulta que implementa la Lista Negra Mutua (Problema 2) ***
    // *** MODIFICACIÓN CRÍTICA: Se cambia 'i.edad = ?' por 'i.edad BETWEEN ? AND ?' ***
    $sql_parejas = "
        SELECT 
            i.id_invitado, 
            i.personaje, 
            i.nickname, 
            i.edad,
            i.id_pareja
        FROM invitado i
        WHERE i.id_invitado != ? 
        AND i.id_pareja IS NULL 
        AND i.edad BETWEEN ? AND ?  -- ⬅️  CAMBIO: Permite un rango de edad
        AND i.id_invitado NOT IN (
            -- Excluir a usuarios que he reportado/bloqueado/skipeado
            SELECT id_usuario_destino 
            FROM bloqueos_reportes 
            WHERE id_usuario_origen = ?
            UNION 
            -- Excluir a usuarios que me han reportado/bloqueado/skipeado
            SELECT id_usuario_origen 
            FROM bloqueos_reportes 
            WHERE id_usuario_destino = ?
        )
        ORDER BY ultima_actividad ASC
        LIMIT 1
    ";

    $stmt = $conexion->prepare($sql_parejas);
    // ⚠️ CAMBIO EN bind_param: Ahora se necesitan 5 'i's: miId, edadMinima, edadMaxima, miId, miId
    $stmt->bind_param("iiiii", $miId, $edadMinima, $edadMaxima, $miId, $miId); 
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($pareja = $resultado->fetch_assoc()) {
        $stmt->close();
        
        // Iniciar transacción para el emparejamiento
        $conexion->begin_transaction();
        
        // 1. Asignar la pareja al usuario actual ($miId)
        $stmt1 = $conexion->prepare("UPDATE invitado SET id_pareja = ? WHERE id_invitado = ?");
        $stmt1->bind_param("ii", $pareja['id_invitado'], $miId);
        if (!$stmt1->execute()) {
             throw new Exception("Error al actualizar mi pareja.");
        }
        $stmt1->close();
        
        // 2. Asignar el usuario actual al nuevo compañero encontrado ($pareja['id_invitado'])
        $stmt2 = $conexion->prepare("UPDATE invitado SET id_pareja = ? WHERE id_invitado = ?");
        $stmt2->bind_param("ii", $miId, $pareja['id_invitado']);
        if (!$stmt2->execute()) {
             throw new Exception("Error al actualizar la pareja del compañero.");
        }
        $stmt2->close();
        
        $conexion->commit();
        
        // Actualizar la sesión del usuario actual
        $_SESSION['invitado']['id_pareja'] = $pareja['id_invitado'];
        
        echo json_encode([
            'status' => 'success', 
            'pareja' => $pareja
        ]);
        
    } else {
        error_log("NO SE ENCONTRÓ PAREJA");
        
        // DEBUG: Ver cuántos usuarios potenciales hay
        // *** MODIFICACIÓN DEBUG: Se cambia 'edad = ?' por 'edad BETWEEN ? AND ?' ***
        $sql_count = "SELECT COUNT(*) as total FROM invitado 
                      WHERE id_invitado != ? AND id_pareja IS NULL AND edad BETWEEN ? AND ?";
        $stmt_count = $conexion->prepare($sql_count);
        // ⚠️ CAMBIO DEBUG: Ahora se necesitan 3 'i's: miId, edadMinima, edadMaxima
        $stmt_count->bind_param("iii", $miId, $edadMinima, $edadMaxima);
        $stmt_count->execute();
        $count_data = $stmt_count->get_result()->fetch_assoc();
        $stmt_count->close();
        
        error_log("Total usuarios en rango de edad sin pareja: " . $count_data['total']);
        
        echo json_encode([
            'status' => 'no_partner', 
            'message' => "No se encontraron compañeros disponibles en el rango de edad [$edadMinima - $edadMaxima].",
            'total_disponibles' => $count_data['total']
        ]);
    }
    
} catch (Exception $e) {
    if (isset($conexion) && is_object($conexion) && method_exists($conexion, 'rollback')) {
        $conexion->rollback();
    }
    error_log("Error en transacción: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Error al emparejar']);
} finally {
    if (isset($conexion) && is_object($conexion) && method_exists($conexion, 'close')) {
        $conexion->close();
    }
}
?>