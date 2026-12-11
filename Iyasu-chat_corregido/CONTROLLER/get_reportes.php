<?php
// CONTROLLER/get_reportes.php
header('Content-Type: application/json');

// --- Configuración de la conexión ---
$host = 'localhost'; // ajusta según tu configuración
$db = 'Iyasu';
$user = 'root';
$pass = '';
// -----------------------------------

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Consulta Mejorada: Utiliza LEFT JOIN para obtener datos de USUARIO o INVITADO.
    $stmt = $pdo->prepare("
        SELECT 
            r.id_reporte, 
            r.tipo_reporte, 
            r.descripcion, 
            r.fecha_reporte, 
            r.estado,
            
            -- IDs de las entidades (uno de estos será NULL)
            r.id_usuario, 
            r.id_invitado,
            
            -- Información del Usuario (si existe)
            u.nickname AS nickname_usuario, 
            u.rol, 
            
            -- Información del Invitado (si existe)
            i.nickname AS nickname_invitado,
            i.personaje
            
        FROM reporte r
        LEFT JOIN usuario u ON r.id_usuario = u.id_usuario 
        LEFT JOIN invitado i ON r.id_invitado = i.id_invitado
        
        ORDER BY r.fecha_reporte DESC
    ");

    $stmt->execute();
    $reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Formatear y unificar los datos para el frontend
    $data_final = [];
    foreach ($reportes as $reporte) {
        $reported_id = null;
        $reported_alias = 'Usuario Eliminado';
        $reported_type = 'Eliminado';

        if ($reporte['id_invitado'] !== null) {
            // Caso: INVITADO
            $reported_id = $reporte['id_invitado'];
            $reported_type = 'Invitado (Anónimo)';
            $reported_alias = $reporte['nickname_invitado'] !== null 
                              ? "{$reporte['nickname_invitado']} ({$reporte['personaje']})"
                              : 'Invitado Eliminado (ID: ' . $reported_id . ')';
        } elseif ($reporte['id_usuario'] !== null) {
            // Caso: USUARIO REGISTRADO
            $reported_id = $reporte['id_usuario'];
            $reported_type = $reporte['rol'] ?? 'Usuario Registrado';
            $reported_alias = $reporte['nickname_usuario'] ?? 'Usuario Eliminado (ID: ' . $reported_id . ')';
        }

        $data_final[] = [
            'id_reporte'      => $reporte['id_reporte'],
            'id_reportado'    => $reported_id,
            'alias_reportado' => $reported_alias,
            'tipo_reportado'  => $reported_type,
            'tipo_reporte'    => $reporte['tipo_reporte'],
            'descripcion'     => $reporte['descripcion'],
            'fecha_reporte'   => $reporte['fecha_reporte'],
            'estado'          => $reporte['estado'],
        ];
    }

    echo json_encode(['status' => 'success', 'data' => $data_final]);

} catch (PDOException $e) {
    error_log("Error de BD en get_reportes.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Error al cargar los reportes.']);
}
?>