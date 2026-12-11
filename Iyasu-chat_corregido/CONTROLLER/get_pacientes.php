<?php
// get_pacientes.php
header('Content-Type: application/json');

$host = 'localhost'; // ajusta según tu configuración
$db = 'Iyasu';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Consulta que une usuario con paciente, solo pacientes
    $stmt = $pdo->prepare("
        SELECT
            u.id_usuario,       -- Usamos id_usuario como el identificador del paciente
            u.documento,
            u.tipo_documento,
            u.correo_electronico,
            u.nickname,
            u.rol,
            u.estado,
            p.nombres,          -- Nombres del paciente
            p.apellidos,
            p.fecha_nacimiento,
            p.edad,
            p.telefono,
            p.curso,
            p.jornada,
            p.domicilio,
            p.nombre_acudiente,
            p.telefono_acudiente
        FROM usuario u
        INNER JOIN paciente p ON u.id_usuario = p.id_usuario
        WHERE u.rol = 'paciente'
    ");

    $stmt->execute();
    $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'data' => $pacientes]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>