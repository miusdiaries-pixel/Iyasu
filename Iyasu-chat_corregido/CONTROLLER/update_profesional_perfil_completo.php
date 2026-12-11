<?php
// CONTROLLER/update_profesional_perfil_completo.php
session_start();
header('Content-Type: application/json');

require_once 'conexion.php';

$response = ['status' => 'error', 'message' => ''];

if (!isset($_SESSION['id_profesional'])) {
    $response['message'] = 'Acceso denegado. Profesional no logueado.';
    echo json_encode($response);
    exit();
}

$profesional_id = $_SESSION['id_profesional'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $response['message'] = 'Error al decodificar JSON: ' . json_last_error_msg();
        echo json_encode($response);
        exit();
    }

    // Validar que el ID coincida
    if ($data['id_usuario'] != $profesional_id) {
        $response['message'] = 'Error de seguridad: ID no coincide.';
        echo json_encode($response);
        exit();
    }

    // Extraer datos
    $nickname = $data['nickname'] ?? '';
    $correo_electronico = $data['correo_electronico'] ?? '';
    $nombres = $data['nombres'] ?? '';
    $apellidos = $data['apellidos'] ?? '';
    $domicilio = $data['domicilio'] ?? '';
    $telefono = $data['telefono'] ?? '';
    $especialidad = $data['especialidad'] ?? '';
    $cargo = $data['cargo'] ?? '';
    $jornada = $data['jornada'] ?? '';
    $num_licencia = $data['num_licencia'] ?? '';

    // Validaciones básicas
    if (empty($nickname) || empty($correo_electronico) || empty($nombres) || empty($especialidad)) {
        $response['message'] = 'Campos obligatorios faltantes.';
        echo json_encode($response);
        exit();
    }

    if (!filter_var($correo_electronico, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Formato de email inválido.';
        echo json_encode($response);
        exit();
    }

    try {
        $conexion->begin_transaction();

        // Actualizar tabla usuario
        $stmt_usuario = $conexion->prepare("
            UPDATE usuario 
            SET nickname = ?, correo_electronico = ? 
            WHERE id_usuario = ?
        ");
        $stmt_usuario->bind_param("ssi", $nickname, $correo_electronico, $profesional_id);
        
        if (!$stmt_usuario->execute()) {
            throw new Exception("Error al actualizar usuario: " . $stmt_usuario->error);
        }
        $stmt_usuario->close();

        // Actualizar tabla profesional
        $stmt_profesional = $conexion->prepare("
            UPDATE profesional 
            SET nombres = ?, apellidos = ?, domicilio = ?, telefono = ?, 
                especialidad = ?, cargo = ?, jornada = ?, num_licencia = ? 
            WHERE id_usuario = ?
        ");
        
        // Convertir vacíos a NULL
        $telefono = empty($telefono) ? null : $telefono;
        $num_licencia = empty($num_licencia) ? null : $num_licencia;
        
        $stmt_profesional->bind_param("ssssssssi", 
            $nombres, $apellidos, $domicilio, $telefono,
            $especialidad, $cargo, $jornada, $num_licencia, 
            $profesional_id
        );
        
        if (!$stmt_profesional->execute()) {
            throw new Exception("Error al actualizar profesional: " . $stmt_profesional->error);
        }
        $stmt_profesional->close();

        $conexion->commit();
        
        $response['status'] = 'success';
        $response['message'] = 'Perfil actualizado correctamente.';

    } catch (Exception $e) {
        $conexion->rollback();
        error_log("Error en update_profesional_perfil_completo.php: " . $e->getMessage());
        $response['message'] = 'Error al actualizar el perfil: ' . $e->getMessage();
    }
} else {
    $response['message'] = 'Método no permitido.';
}

echo json_encode($response);
?>