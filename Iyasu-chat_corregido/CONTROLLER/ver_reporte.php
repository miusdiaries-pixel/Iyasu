<?php
// CONTROLLER/ver_reporte.php
header('Content-Type: application/json');

// --- Configuración de la conexión ---
$host = 'localhost';
$db = 'iyasu'; // <<<<<<<<<< CORRECCIÓN: 'iyasu' en minúsculas
$user = 'root';
$pass = '';
// -----------------------------------

if (!isset($_GET['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'ID de reporte no proporcionado.']);
    exit;
}

$id_reporte = $_GET['id'];

try {
    // Usando la configuración de tu BD
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Consulta para obtener el reporte específico y sus detalles de usuario/invitado
    $stmt = $pdo->prepare("
        SELECT 
            r.id_reporte, 
            r.tipo_reporte, 
            r.descripcion, 
            r.fecha_reporte, 
            r.estado,
            
            r.id_usuario, 
            r.id_invitado,
            
            u.nickname AS nickname_usuario, 
            u.rol, 
            u.correo_electronico, 
            
            i.nickname AS nickname_invitado,
            i.personaje,
            i.edad
            
        FROM reporte r
        LEFT JOIN usuario u ON r.id_usuario = u.id_usuario 
        LEFT JOIN invitado i ON r.id_invitado = i.id_invitado
        WHERE r.id_reporte = ?
    ");
    $stmt->execute([$id_reporte]);
    $reporte = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reporte) {
        echo json_encode(['status' => 'error', 'message' => 'Reporte no encontrado.']);
        exit;
    }
    
    // Unificación de la información del reportado
    $reported_id = null;
    $reported_alias = 'Usuario Eliminado';
    $reported_type = 'Eliminado';
    $reported_details = [];

    if ($reporte['id_invitado'] !== null) {
        // Caso: INVITADO
        $reported_id = $reporte['id_invitado'];
        $reported_type = 'Invitado (Anónimo)';
        $reported_alias = $reporte['nickname_invitado'] !== null 
                              ? "{$reporte['nickname_invitado']} ({$reporte['personaje']})"
                              : 'Invitado Eliminado (ID: ' . $reported_id . ')';
        $reported_details = [
            'ID' => $reporte['id_invitado'],
            'Alias' => $reporte['nickname_invitado'] ?? 'N/A',
            'Personaje' => $reporte['personaje'] ?? 'N/A',
            'Edad' => $reporte['edad'] ?? 'N/A'
        ];
    } elseif ($reporte['id_usuario'] !== null) {
        // Caso: USUARIO REGISTRADO
        $reported_id = $reporte['id_usuario'];
        $reported_type = $reporte['rol'] ?? 'Usuario Registrado';
        $reported_alias = $reporte['nickname_usuario'] ?? 'Usuario Eliminado (ID: ' . $reported_id . ')';
        $reported_details = [
            'ID' => $reporte['id_usuario'],
            'Alias' => $reporte['nickname_usuario'] ?? 'N/A',
            'Rol' => $reporte['rol'] ?? 'N/A',
            'Correo' => $reporte['correo_electronico'] ?? 'N/A'
        ];
    }

    $data_final = [
        'status' => 'success',
        'reporte' => [
            'id_reporte'      => $reporte['id_reporte'],
            'tipo_reporte'    => $reporte['tipo_reporte'],
            'descripcion'     => $reporte['descripcion'],
            'fecha_reporte'   => $reporte['fecha_reporte'],
            'estado'          => $reporte['estado'],
            'id_reportado'    => $reported_id,
            'alias_reportado' => $reported_alias,
            'tipo_reportado'  => $reported_type,
            'detalles_reportado' => $reported_details // Detalles específicos para el modal
        ]
    ];

    echo json_encode($data_final);

} catch (PDOException $e) {
    // Si el error persiste, revisa el log del servidor web para ver si hay errores de sintaxis en el PHP
    error_log("Error de BD en ver_reporte.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Error al obtener el detalle del reporte.']);
}
?>