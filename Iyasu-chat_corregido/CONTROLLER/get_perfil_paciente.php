<?php
// CONTROLLER/get_perfil_paciente.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/conexion.php'; 

$response = ['status' => 'error', 'message' => 'Error desconocido.'];

if (!isset($_SESSION['id_paciente'])) {
    $response['message'] = 'Usuario no autenticado.';
    echo json_encode($response);
    exit();
}

$id_paciente_usuario = $_SESSION['id_paciente'];

if (!isset($conexion) || !$conexion instanceof mysqli) {
    $response['message'] = 'Error de conexión a la base de datos.';
    echo json_encode($response);
    exit();
}

try {
    $stmt = $conexion->prepare("
        SELECT 
            u.id_usuario, 
            u.correo_electronico,
            u.tipo_documento,
            u.documento,
            u.nickname,
            u.foto_perfil_url,
            p.nombres, 
            p.apellidos, 
            p.telefono, 
            p.fecha_nacimiento, 
            p.domicilio, 
            p.curso, 
            p.jornada, 
            p.nombre_acudiente, 
            p.telefono_acudiente
        FROM 
            usuario u
        INNER JOIN 
            paciente p ON u.id_usuario = p.id_usuario
        WHERE 
            u.id_usuario = ?
    ");

    if (!$stmt) {
        throw new mysqli_sql_exception("Error al preparar la consulta: " . $conexion->error);
    }

    $stmt->bind_param("i", $id_paciente_usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $paciente_data = $result->fetch_assoc();
        
        // CORRECCIÓN CLAVE: Procesar la URL de la foto
        if (!empty($paciente_data['foto_perfil_url'])) {
            // Si la URL no empieza con /, hacerla absoluta
            if (strpos($paciente_data['foto_perfil_url'], '/') !== 0) {
                $paciente_data['foto_perfil_url'] = '/' . $paciente_data['foto_perfil_url'];
            }
        } else {
            // Usar la imagen predeterminada
            $paciente_data['foto_perfil_url'] = '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png';
        }
        
        // Limpieza de datos
        $paciente_data['telefono'] = (empty($paciente_data['telefono']) || $paciente_data['telefono'] == 0) ? '' : (string)$paciente_data['telefono'];
        $paciente_data['curso'] = (empty($paciente_data['curso']) || $paciente_data['curso'] == 0) ? '' : (string)$paciente_data['curso'];
        $paciente_data['telefono_acudiente'] = (empty($paciente_data['telefono_acudiente']) || $paciente_data['telefono_acudiente'] == 0) ? '' : (string)$paciente_data['telefono_acudiente'];

        $response['status'] = 'success';
        $response['message'] = 'Perfil cargado exitosamente.';
        $response['data'] = $paciente_data;
    } else {
        $response['status'] = 'success';
        $response['message'] = 'No se encontraron datos de perfil.';
        $response['data'] = null;
    }
    
    $stmt->close();

} catch (mysqli_sql_exception $e) {
    error_log("Error de base de datos en get_perfil_paciente.php: " . $e->getMessage());
    $response['message'] = 'Error al cargar el perfil.';
} finally {
    if (isset($conexion) && $conexion instanceof mysqli) {
        $conexion->close();
    }
}

echo json_encode($response);
?>