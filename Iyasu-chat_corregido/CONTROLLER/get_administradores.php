<?php
header('Content-Type: application/json');

$host = 'localhost'; // ajusta según tu configuración
$db = 'Iyasu';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("
        SELECT 
            u.id_usuario, u.documento, u.tipo_documento, u.correo_electronico, u.nickname, u.rol, u.estado,
            a.nombres, a.apellidos, a.cargo
        FROM usuario u
        INNER JOIN administrador a ON u.id_usuario = a.id_usuario
        WHERE u.rol = 'administrador'
    ");

    $stmt->execute();
    $administradores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'data' => $administradores]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
