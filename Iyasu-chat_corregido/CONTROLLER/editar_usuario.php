<?php
require_once("conexion.php");
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$id     = intval($data['id'] ?? 0);
$nombre = trim($data['nombre'] ?? '');
$email  = trim($data['email'] ?? '');
$rol    = trim($data['rol'] ?? '');
$estado = trim($data['estado'] ?? '');

if ($id === 0 || $nombre === '' || $email === '' || $rol === '' || $estado === '') {
    echo json_encode(['status' => 'error', 'message' => 'Todos los campos son obligatorios']);
    exit;
}

try {
    $stmt = $conexion->prepare("UPDATE usuario SET nickname = ?, correo_electronico = ?, rol = ?, estado = ? WHERE id_usuario = ?");
    $stmt->bind_param("ssssi", $nombre, $email, $rol, $estado, $id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Usuario actualizado correctamente']);
    } else {
        throw new Exception($stmt->error);
    }

    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error al actualizar: ' . $e->getMessage()]);
}
