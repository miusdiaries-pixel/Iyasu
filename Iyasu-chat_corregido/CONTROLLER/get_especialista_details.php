<?php
// CONTROLLER/get_especialista_details.php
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
        throw new Exception('ID de especialista no proporcionado.');
    }

    $stmt = $pdo->prepare("
        SELECT u.id_usuario, u.nickname, u.correo_electronico, u.tipo_documento, u.documento, u.estado,
               p.nombres, p.apellidos, p.domicilio, p.telefono, p.especialidad, p.cargo, p.jornada, p.num_licencia
        FROM usuario u
        JOIN profesional p ON u.id_usuario = p.id_usuario
        WHERE u.id_usuario = :id AND u.rol = 'profesional'
    ");
    $stmt->execute([':id' => $id_usuario]);
    $especialista = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($especialista) {
        $response['status'] = 'success';
        $response['data'] = $especialista;
    } else {
        $response['message'] = 'Especialista no encontrado o no tiene el rol de profesional.';
    }

} catch (PDOException $e) {
    $response['message'] = 'Error de base de datos: ' . $e->getMessage();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>