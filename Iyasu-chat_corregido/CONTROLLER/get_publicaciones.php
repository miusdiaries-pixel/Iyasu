<?php
// get_publicaciones.php
header('Content-Type: application/json');
session_start();
require_once './conexion.php';

$response = [
    'status' => 'error',
    'message' => 'Error desconocido.'
];

try {
    if (!isset($conexion) || $conexion->connect_error) {
        throw new Exception("La conexión a la base de datos no está disponible o es inválida.");
    }

    // Consulta SQL MODIFICADA para incluir foto de perfil
    $sql = "SELECT p.id_publicacion, p.contenido, p.fecha_publicacion, p.hora_publicacion, p.estado,
                   u.nickname, u.rol, u.foto_perfil_url,
                   CASE
                       WHEN u.rol = 'administrador' THEN a.nombres
                       WHEN u.rol = 'profesional' THEN pr.nombres
                       WHEN u.rol = 'paciente' THEN pa.nombres
                       ELSE u.nickname
                   END AS nombre_autor
            FROM publicacion p
            LEFT JOIN usuario u_admin ON p.id_administrador_autor = u_admin.id_usuario
            LEFT JOIN usuario u_prof ON p.id_profesional_autor = u_prof.id_usuario
            LEFT JOIN usuario u_pac ON p.id_paciente_autor = u_pac.id_usuario
            LEFT JOIN usuario u ON u.id_usuario = COALESCE(u_admin.id_usuario, u_prof.id_usuario, u_pac.id_usuario)
            LEFT JOIN administrador a ON p.id_administrador_autor = a.id_usuario
            LEFT JOIN profesional pr ON p.id_profesional_autor = pr.id_usuario
            LEFT JOIN paciente pa ON p.id_paciente_autor = pa.id_usuario
            WHERE p.estado IN ('activa', 'inactiva', 'pendiente')
            ORDER BY p.fecha_publicacion DESC, p.hora_publicacion DESC";

    $resultado = $conexion->query($sql);

    $publicaciones = [];
    if ($resultado) {
        if ($resultado->num_rows > 0) {
            while ($fila = $resultado->fetch_assoc()) {
                // Asegurar que la ruta de la foto sea correcta
                $fila['foto_perfil_url'] = !empty($fila['foto_perfil_url']) ? '../' . $fila['foto_perfil_url'] : '../ASSETS/IMG/Foto predeterminada.png';
                $publicaciones[] = $fila;
            }
        }
        $resultado->free();
    } else {
        throw new Exception("Error en la consulta SQL: " . $conexion->error);
    }

    $response['status'] = 'success';
    $response['message'] = 'Publicaciones cargadas exitosamente.';
    $response['data'] = $publicaciones;

} catch (Exception $e) {
    $response['message'] = 'Error al cargar publicaciones: ' . $e->getMessage();
    error_log('Error en get_publicaciones.php: ' . $e->getMessage());
}

echo json_encode($response);
?>