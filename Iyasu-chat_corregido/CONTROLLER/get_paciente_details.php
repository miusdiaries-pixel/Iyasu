<?php
// CONTROLLER/get_paciente_details.php
header('Content-Type: application/json');

$host = 'localhost';
$db = 'Iyasu';
$user = 'root';
$pass = '';

$response = ['status' => 'error', 'message' => ''];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $id_usuario = $_GET['id'] ?? null;

    if (!$id_usuario) {
        throw new Exception('ID de paciente no proporcionado.');
    }

    $stmt = $pdo->prepare("
        SELECT u.id_usuario, u.nickname, u.correo_electronico, u.tipo_documento, u.documento, u.estado,
               p.nombres, p.apellidos, p.fecha_nacimiento, p.edad, p.telefono, p.curso, p.jornada, p.domicilio, p.nombre_acudiente, p.telefono_acudiente
        FROM usuario u
        JOIN paciente p ON u.id_usuario = p.id_usuario
        WHERE u.id_usuario = :id AND u.rol = 'paciente'
    ");
    $stmt->execute([':id' => $id_usuario]);
    $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($paciente) {
        $response['status'] = 'success';
        $response['data'] = $paciente;
    } else {
        $response['message'] = 'Paciente no encontrado o no tiene el rol de paciente.';
    }

} catch (PDOException $e) {
    $response['message'] = 'Error de base de datos: ' . $e->getMessage();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>