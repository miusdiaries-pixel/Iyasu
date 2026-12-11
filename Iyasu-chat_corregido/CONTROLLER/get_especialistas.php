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
            p.nombres, p.apellidos, p.domicilio, p.telefono, p.especialidad, p.cargo, p.jornada, p.num_licencia
        FROM usuario u
        INNER JOIN profesional p ON u.id_usuario = p.id_usuario
        WHERE u.rol = 'profesional'
    ");

    $stmt->execute();
    $especialistas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'data' => $especialistas]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
