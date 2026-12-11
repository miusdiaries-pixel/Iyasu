<?php
// CONTROLLER/get_usuario_details.php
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
        throw new Exception('ID de usuario no proporcionado.');
    }

    $stmt = $pdo->prepare("SELECT id_usuario, nickname, correo_electronico, rol, estado FROM usuario WHERE id_usuario = :id");
    $stmt->execute([':id' => $id_usuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        $response['status'] = 'success';
        $response['data'] = $usuario;
    } else {
        $response['message'] = 'Usuario no encontrado.';
    }

} catch (PDOException $e) {
    $response['message'] = 'Error de base de datos: ' . $e->getMessage();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>