<?php
require_once("conexion.php");

// Leer el JSON recibido
$input = file_get_contents("php://input");

if (empty($input)) {
    echo json_encode(["status" => "error", "message" => "No se recibió ningún dato"]);
    exit;
}

$data = json_decode($input, true);

// Guardar datos para depuración (opcional, puedes comentarlo en producción)
file_put_contents("debug_log.txt", print_r($data, true));

if (!isset($data["id"]) || !isset($data["tipo"])) {
    echo json_encode(["status" => "error", "message" => "ID o tipo no recibidos"]);
    exit;
}

$id = $data["id"];
$tipo = $data["tipo"];

// Siempre trabajaremos con la tabla usuario
$tabla = "usuario";
$campo = "id_usuario";

// Consultar estado actual
$sql_estado = "SELECT estado FROM $tabla WHERE $campo = ?";
$stmt = $conexion->prepare($sql_estado);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => ucfirst($tipo) . " no encontrado"]);
    exit;
}

$row = $result->fetch_assoc();
$estado_actual = $row["estado"];

// Alternar estado
$nuevo_estado = ($estado_actual === "activo") ? "inhabilitado" : "activo";

// Actualizar estado
$sql_update = "UPDATE $tabla SET estado = ? WHERE $campo = ?";
$stmt_update = $conexion->prepare($sql_update);
$stmt_update->bind_param("si", $nuevo_estado, $id);

if ($stmt_update->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => ucfirst($tipo) . " " . ($nuevo_estado === "activo" ? "activado" : "inhabilitado") . " correctamente"
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Error al actualizar el estado de " . $tipo]);
}
?>
