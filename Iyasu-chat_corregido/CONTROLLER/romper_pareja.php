<?php
session_start();
include_once("conexion.php"); // Asegúrate de que esta ruta sea correcta

if (!isset($_SESSION['invitado'])) {
    header("Location: ../VIEW/Iyasu3.php");
    exit;
}

$miId = $_SESSION['invitado']['id_invitado'];

try {
    // 1. Obtener el ID de la pareja del usuario actual
    $stmt = $conexion->prepare("SELECT id_pareja FROM invitado WHERE id_invitado = ?");
    $stmt->bind_param("i", $miId);
    $stmt->execute();
    $result = $stmt->get_result();
    $pareja = $result->fetch_assoc();
    $parejaId = $pareja['id_pareja'];

    // 2. Si hay una pareja, romper el emparejamiento para ambos
    if ($parejaId) {
        $stmt_update = $conexion->prepare("UPDATE invitado SET id_pareja = NULL WHERE id_invitado = ? OR id_invitado = ?");
        $stmt_update->bind_param("ii", $miId, $parejaId);
        $stmt_update->execute();
    }
    
    // 3. Eliminar la pareja de la sesión
    unset($_SESSION['invitado']['id_pareja']);

} catch (Exception $e) {
    // Puedes loggear el error o mostrar un mensaje
    error_log("Error al romper la pareja: " . $e->getMessage());
}

// 4. Redirigir al usuario de vuelta a la página del chat para iniciar una nueva búsqueda
header("Location: ../VIEW/Iyasu5.php");
exit;
?>