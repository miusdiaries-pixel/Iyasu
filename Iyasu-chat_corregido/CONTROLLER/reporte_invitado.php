<?php
// reporte_invitado.php
session_start();
header('Content-Type: application/json');

include_once("../controller/conexion.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Método de solicitud no permitido.']);
    exit;
}

if (!isset($_SESSION['invitado'])) {
    echo json_encode(['status' => 'error', 'message' => 'Usuario invitado no autenticado.']);
    exit;
}

$reporteData = json_decode(file_get_contents('php://input'), true);

if (!isset($reporteData['reason']) || !isset($reporteData['parejaId'])) {
    echo json_encode(['status' => 'error', 'message' => 'Datos de reporte incompletos.']);
    exit;
}

$id_invitado_origen = $_SESSION['invitado']['id_invitado'];
$id_invitado_destino = $reporteData['parejaId'];
$reason = $reporteData['reason'];
$otherReason = isset($reporteData['otherReason']) ? $reporteData['otherReason'] : '';

$descripcion = ($reason === 'otro' && !empty($otherReason)) ? $otherReason : $reason;

try {
    $conexion->begin_transaction();

    // 1. Insertar el reporte en la tabla `reporte`
    $stmt_reporte = $conexion->prepare("INSERT INTO reporte (id_invitado, tipo_reporte, descripcion) VALUES (?, ?, ?)");
    $stmt_reporte->bind_param("iss", $id_invitado_destino, $reason, $descripcion); 
    // Notice that `id_invitado_destino` is used here, as the report is about the other user.
    $stmt_reporte->execute();
    $stmt_reporte->close();

    // 2. Insertar el bloqueo/reporte en la tabla `bloqueos_reportes`
    $stmt_bloqueo = $conexion->prepare("INSERT INTO bloqueos_reportes (id_usuario_origen, id_usuario_destino, tipo_accion) VALUES (?, ?, 'reporte')");
    $stmt_bloqueo->bind_param("ii", $id_invitado_origen, $id_invitado_destino);
    $stmt_bloqueo->execute();
    $stmt_bloqueo->close();

    // 3. Forzar la desvinculación de la pareja
    $stmt_update = $conexion->prepare("UPDATE invitado SET id_pareja = NULL WHERE id_invitado = ?");
    $stmt_update->bind_param("i", $id_invitado_origen);
    $stmt_update->execute();
    $stmt_update->close();

    // 4. Actualizar la sesión del usuario para reflejar el cambio
    $_SESSION['invitado']['id_pareja'] = null;

    $conexion->commit();
    echo json_encode(['status' => 'success', 'message' => 'Reporte enviado y usuario bloqueado.']);

} catch (mysqli_sql_exception $e) {
    $conexion->rollback();
    echo json_encode(['status' => 'error', 'message' => 'Error al procesar el reporte: ' . $e->getMessage()]);
}

$conexion->close();
?>