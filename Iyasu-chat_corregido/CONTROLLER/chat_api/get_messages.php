<?php
session_start();
// Asegúrate de que esta ruta sea correcta
include_once('../conexion.php'); 

header('Content-Type: application/json');

if (!isset($_SESSION['invitado'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesión no válida.']);
    exit;
}

$miId = $_SESSION['invitado']['id_invitado'];
$miParejaId = $_SESSION['invitado']['id_pareja'];

// ⭐ FIX CRÍTICO: Actualizar la última actividad del invitado
// Esto previene que el script limpiar_invitados.php lo elimine si está activo en el chat.
try {
    $stmt_update_actividad = $conexion->prepare("UPDATE invitado SET ultima_actividad = NOW() WHERE id_invitado = ?");
    $stmt_update_actividad->bind_param("i", $miId);
    $stmt_update_actividad->execute(); 
    $stmt_update_actividad->close();
} catch (Exception $e) {
    // Es un error menor, se registra pero no interrumpe el flujo principal.
    error_log("Advertencia: Error al actualizar actividad en get_messages.php: " . $e->getMessage());
}
// ⭐ FIN DEL FIX

// 1. Verificar si la pareja sigue siendo válida en la DB (Verificación mutua)
if ($miParejaId) {
    // Revisa la DB para confirmar que mi pareja aún me tenga asignado.
    $stmt_check_pareja = $conexion->prepare("SELECT id_pareja FROM invitado WHERE id_invitado = ?");
    $stmt_check_pareja->bind_param("i", $miParejaId);
    $stmt_check_pareja->execute();
    $result_pareja = $stmt_check_pareja->get_result();
    $pareja_data = $result_pareja->fetch_assoc();
    $stmt_check_pareja->close();

    // Si la pareja fue eliminada O si su id_pareja NO es mi ID (fui desvinculado por ellos)
    if (!$pareja_data || $pareja_data['id_pareja'] != $miId) {
        // Desvincular de la sesión y actualizar la variable local
        $_SESSION['invitado']['id_pareja'] = null;
        $miParejaId = null;
    }
}

// 2. Si no hay pareja asignada (después de la verificación o si ya estaba null)
if (!$miParejaId) {
    // Indica al JS que la pareja fue rota, forzando el reinicio del chat.
    echo json_encode(['status' => 'no_partner', 'message' => 'Su compañero se ha desconectado o el chat ha terminado.']);
    exit;
}

try {
    // 3. Obtiene y devuelve los mensajes si el emparejamiento es válido
    $stmt = $conexion->prepare("SELECT id_envia, globo, fecha FROM mensajes_anonimo 
                                 WHERE (id_envia= ? AND id_recibe = ?) 
                                 OR (id_envia = ? AND id_recibe = ?) 
                                 ORDER BY fecha ASC");
    $stmt->bind_param("iiii", $miId, $miParejaId, $miParejaId, $miId);
    $stmt->execute();
    $result = $stmt->get_result();

    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = [
            'is_outgoing' => ($row['id_envia'] == $miId),
            'text' => $row['globo'],
            'timestamp' => $row['fecha']
        ];
    }
    $stmt->close();

    echo json_encode(['status' => 'success', 'messages' => $messages]);

} catch (Exception $e) {
    error_log("Error al obtener mensajes: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Error al cargar mensajes.']);
} finally {
    if (isset($conexion) && is_object($conexion) && method_exists($conexion, 'close')) {
        $conexion->close();
    }
}
?>