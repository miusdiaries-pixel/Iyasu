<?php
// CONTROLLER/get_admin_details.php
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
        throw new Exception('ID de administrador no proporcionado.');
    }

    $stmt = $pdo->prepare("
        SELECT u.id_usuario, u.nickname, u.correo_electronico, u.tipo_documento, u.documento, u.estado,
               a.nombres, a.apellidos, a.cargo
        FROM usuario u
        JOIN administrador a ON u.id_usuario = a.id_usuario
        WHERE u.id_usuario = :id AND u.rol = 'administrador'
    ");
    $stmt->execute([':id' => $id_usuario]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        $response['status'] = 'success';
        $response['data'] = $admin;
    } else {
        $response['message'] = 'Administrador no encontrado o no tiene el rol de administrador.';
    }

} catch (PDOException $e) {
    $response['message'] = 'Error de base de datos: ' . $e->getMessage();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>