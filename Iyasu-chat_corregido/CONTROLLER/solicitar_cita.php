<?php
// CONTROLLER/solicitar_cita.php
session_start();
header('Content-Type: application/json');
require_once 'conexion.php'; // Incluye tu archivo de conexión a mysqli

$response = ['status' => 'error', 'message' => ''];

// Verificar si el paciente está logueado
if (!isset($_SESSION['id_paciente'])) {
    $response['message'] = 'Usuario no autenticado como paciente.';
    echo json_encode($response);
    exit();
}

// ----------------------------------------------------------------------
// CORRECCIÓN CLAVE: Cambiamos 'id_profesional' por 'profesional_id'
// ----------------------------------------------------------------------

// Recoger datos del POST (JSON)
$data = json_decode(file_get_contents("php://input"), true);

$id_paciente = $_SESSION['id_paciente'];
$fecha = $data['fecha'] ?? '';
$hora = $data['hora'] ?? '';
$id_profesional = $data['profesional_id'] ?? ''; // <--- CORRECCIÓN APLICADA AQUÍ

if (empty($fecha) || empty($hora) || empty($id_profesional)) {
    // Este mensaje de error se dispara si falta fecha, hora O el profesional ID
    $response['message'] = 'Datos incompletos para la cita.';
    echo json_encode($response);
    exit();
}

// ----------------------------------------------------------------------
// CONTINÚA LA LÓGICA DE VERIFICACIÓN E INSERCIÓN
// ----------------------------------------------------------------------

// Verificar que el id_profesional exista y sea un profesional activo
$sql_check_prof = "SELECT id_usuario FROM usuario WHERE id_usuario = ? AND rol = 'profesional' AND estado = 'activo'";
$stmt_check_prof = $conexion->prepare($sql_check_prof);

if (!$stmt_check_prof) {
    $response['message'] = 'Error al preparar la verificación del profesional: ' . $conexion->error;
    echo json_encode($response);
    exit();
}
$stmt_check_prof->bind_param("i", $id_profesional);
$stmt_check_prof->execute();
$result_check_prof = $stmt_check_prof->get_result();

if ($result_check_prof->num_rows === 0) {
    $response['message'] = 'El especialista seleccionado no es válido o no está activo.';
    echo json_encode($response);
    $stmt_check_prof->close();
    exit();
}
$stmt_check_prof->close();


// Insertar la cita en la tabla 'citas'
$sql_insert_cita = "INSERT INTO citas (id_paciente, id_profesional, fecha, hora) VALUES (?, ?, ?, ?)";
$stmt_insert_cita = $conexion->prepare($sql_insert_cita);

if (!$stmt_insert_cita) {
    $response['message'] = 'Error al preparar la inserción de la cita: ' . $conexion->error;
    echo json_encode($response);
    exit();
}

// Los tipos son: i (int) para id_paciente, i (int) para id_profesional, s (string) para fecha, s (string) para hora
$stmt_insert_cita->bind_param("iiss", $id_paciente, $id_profesional, $fecha, $hora);

if ($stmt_insert_cita->execute()) {
    $response['status'] = 'success';
    $response['message'] = 'Cita solicitada exitosamente.';
    
    // Opcional: Obtener el ID de la cita recién creada para otros usos
    $id_cita_creada = $conexion->insert_id;
    $response['id_cita'] = $id_cita_creada;

} else {
    // Error al ejecutar la inserción
    $response['message'] = 'Error al agendar la cita: ' . $stmt_insert_cita->error;
}

$stmt_insert_cita->close();
// Ya no cierro la conexión porque se puede necesitar en otro script si se incluye.
// $conexion->close(); 

echo json_encode($response);
?>