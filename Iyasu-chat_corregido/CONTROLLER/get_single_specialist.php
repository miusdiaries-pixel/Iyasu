<?php
// CONTROLLER/get_single_specialist.php
session_start(); // Puedes necesitar la sesión para verificar roles, etc.
header('Content-Type: application/json');

require_once 'conexion.php'; // Tu archivo de conexión a mysqli

$response = ['status' => 'error', 'message' => ''];

// Verificar si se proporcionó un ID de especialista en la URL
$id_especialista = $_GET['id'] ?? null;

if (empty($id_especialista)) {
    $response['message'] = 'ID de especialista no proporcionado.';
    echo json_encode($response);
    exit();
}

// Opcional: Si quieres que solo un profesional pueda ver sus propios datos completos,
// añade una verificación de sesión aquí:
// if (isset($_SESSION['id_profesional']) && $_SESSION['id_profesional'] != $id_especialista) {
//     $response['message'] = 'No autorizado para ver este perfil.';
//     echo json_encode($response);
//     exit();
// }


if (!isset($conexion) || !$conexion instanceof mysqli) {
    $response['message'] = 'Error: La conexión a la base de datos no está disponible.';
    echo json_encode($response);
    exit();
}

try {
    $stmt = $conexion->prepare("
        SELECT 
            u.id_usuario, u.documento, u.tipo_documento, u.correo_electronico, u.nickname, u.rol, u.estado,
            p.nombres, p.apellidos, p.domicilio, p.telefono, p.especialidad, p.cargo, p.jornada, p.num_licencia
        FROM usuario u
        INNER JOIN profesional p ON u.id_usuario = p.id_usuario
        WHERE u.id_usuario = ? AND u.rol = 'profesional'
    ");

    if (!$stmt) {
        throw new Exception("Error al preparar la consulta del especialista: " . $conexion->error);
    }

    $stmt->bind_param("i", $id_especialista);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $response['status'] = 'success';
        $response['data'] = $data;
    } else {
        $response['message'] = 'Especialista no encontrado o no es un profesional válido.';
    }

    $stmt->close();

} catch (Exception $e) {
    error_log("Error en get_single_specialist.php: " . $e->getMessage());
    $response['message'] = 'Error interno del servidor al cargar datos del especialista.';
} finally {
    $conexion->close();
}

echo json_encode($response);
?>