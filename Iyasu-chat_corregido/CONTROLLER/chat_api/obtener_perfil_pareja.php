<?php
session_start();
include_once('../conexion.php'); 

header('Content-Type: application/json');

if (!isset($_SESSION['invitado']) || !isset($_GET['id_pareja'])) {
    echo json_encode(['status' => 'error', 'message' => 'ID de pareja no válido.']);
    exit;
}

$parejaId = $_GET['id_pareja'];

$sql = "SELECT id_invitado, nickname, personaje, fecha_ingreso FROM invitado WHERE id_invitado = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $parejaId);
$stmt->execute();
$result = $stmt->get_result();
$pareja = $result->fetch_assoc();

if ($pareja) {
    $response = [
        'status' => 'success',
        // ¡CORRECCIÓN AÑADIDA!
        'id_invitado' => $pareja['id_invitado'], 
        'nickname' => $pareja['nickname'],
        'personaje' => $pareja['personaje'],
        'fecha_ingreso' => $pareja['fecha_ingreso'] 
    ];
    echo json_encode($response);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Pareja no encontrada.']);
}

$stmt->close();
$conexion->close();
?>