<?php
// CONTROLLER/update_specialist_profile.php
session_start();
header('Content-Type: application/json');

// Incluye tu archivo de conexión a mysqli
require_once 'conexion.php'; 

$response = ['status' => 'error', 'message' => ''];

// 1. Verificar autenticación del profesional
if (!isset($_SESSION['id_profesional'])) {
    $response['message'] = 'Acceso denegado. Usuario no autenticado como profesional.';
    echo json_encode($response);
    exit();
}

$current_profesional_id = $_SESSION['id_profesional'];

// 2. Obtener y decodificar los datos JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    $response['message'] = 'Error al decodificar JSON: ' . json_last_error_msg();
    echo json_encode($response);
    exit();
}

// 3. Validar datos obligatorios
// Asegúrate de que el ID recibido sea el mismo que el de la sesión para evitar edición no autorizada
$id_usuario = $data['id_usuario'] ?? null;
$nickname = $data['nickname'] ?? '';
$correo_electronico = $data['correo_electronico'] ?? '';
$tipo_documento = $data['tipo_documento'] ?? '';
$documento = $data['documento'] ?? '';
$estado = $data['estado'] ?? '';

// Datos opcionales del profesional
$nombres = $data['nombres'] ?? null;
$apellidos = $data['apellidos'] ?? null;
$domicilio = $data['domicilio'] ?? null;
$telefono = $data['telefono'] ?? null;
$especialidad = $data['especialidad'] ?? null;
$cargo = $data['cargo'] ?? null;
$jornada = $data['jornada'] ?? null;
$num_licencia = $data['num_licencia'] ?? null;

// Requeridos
if (empty($id_usuario) || empty($nickname) || empty($correo_electronico) || empty($tipo_documento) || empty($documento) || empty($estado)) {
    $response['message'] = 'Faltan campos obligatorios de usuario (nickname, email, tipo/num documento, estado).';
    echo json_encode($response);
    exit();
}

// Asegurarse de que el ID que se intenta actualizar coincide con el ID del profesional logueado
if ($id_usuario != $current_profesional_id) {
    $response['message'] = 'Error de seguridad: Intentando actualizar un ID de usuario diferente al de la sesión.';
    echo json_encode($response);
    exit();
}

// Validar correo electrónico
if (!filter_var($correo_electronico, FILTER_VALIDATE_EMAIL)) {
    $response['message'] = 'El formato del correo electrónico es inválido.';
    echo json_encode($response);
    exit();
}

// 4. Iniciar transacción para asegurar la consistencia de los datos
$conexion->begin_transaction();

try {
    // 5. Actualizar la tabla 'usuario'
    $stmt_usuario = $conexion->prepare("UPDATE usuario SET nickname = ?, correo_electronico = ?, tipo_documento = ?, documento = ?, estado = ? WHERE id_usuario = ?");
    if (!$stmt_usuario) {
        throw new Exception("Error al preparar la actualización de usuario: " . $conexion->error);
    }
    $stmt_usuario->bind_param("sssssi", $nickname, $correo_electronico, $tipo_documento, $documento, $estado, $id_usuario);
    if (!$stmt_usuario->execute()) {
        throw new Exception("Error al ejecutar la actualización de usuario: " . $stmt_usuario->error);
    }
    $stmt_usuario->close();

    // 6. Actualizar la tabla 'profesional' (todos los campos son opcionales en el frontend)
    // Se usan consultas separadas para facilitar el manejo de campos nulos en MySQL.
    // Si un campo viene como null desde JS, lo convertimos a NULL en la BD, o a '0' si es tu convención para vacíos.

    $sql_profesional = "UPDATE profesional SET ";
    $params = [];
    $types = "";
    
    // Nombres
    if ($nombres !== null) { $sql_profesional .= "nombres = ?, "; $params[] = $nombres; $types .= "s"; } else { $sql_profesional .= "nombres = NULL, "; }
    // Apellidos
    if ($apellidos !== null) { $sql_profesional .= "apellidos = ?, "; $params[] = $apellidos; $types .= "s"; } else { $sql_profesional .= "apellidos = NULL, "; }
    // Domicilio
    if ($domicilio !== null) { $sql_profesional .= "domicilio = ?, "; $params[] = $domicilio; $types .= "s"; } else { $sql_profesional .= "domicilio = NULL, "; }
    // Telefono
    if ($telefono !== null) { $sql_profesional .= "telefono = ?, "; $params[] = $telefono; $types .= "s"; } else { $sql_profesional .= "telefono = NULL, "; }
    // Especialidad
    if ($especialidad !== null) { $sql_profesional .= "especialidad = ?, "; $params[] = $especialidad; $types .= "s"; } else { $sql_profesional .= "especialidad = NULL, "; }
    // Cargo
    if ($cargo !== null) { $sql_profesional .= "cargo = ?, "; $params[] = $cargo; $types .= "s"; } else { $sql_profesional .= "cargo = NULL, "; }
    // Jornada
    if ($jornada !== null) { $sql_profesional .= "jornada = ?, "; $params[] = $jornada; $types .= "s"; } else { $sql_profesional .= "jornada = NULL, "; }
    // Número de Licencia
    if ($num_licencia !== null) { $sql_profesional .= "num_licencia = ?, "; $params[] = $num_licencia; $types .= "s"; } else { $sql_profesional .= "num_licencia = NULL, "; }

    // Eliminar la última coma y espacio si hay campos para actualizar
    if (!empty($params)) {
        $sql_profesional = rtrim($sql_profesional, ", ");
    } else {
        // Si no hay campos opcionales para actualizar, solo se actualiza la tabla usuario.
        // No necesitamos lanzar una excepción, solo continuar.
        // Opcional: podrías considerar si esto debería ser un error si esperas campos opcionales.
    }
    
    $sql_profesional .= " WHERE id_usuario = ?";
    $params[] = $id_usuario; // Añadir el ID al final de los parámetros
    $types .= "i"; // Añadir el tipo 'i' para el ID

    $stmt_profesional = $conexion->prepare($sql_profesional);
    if (!$stmt_profesional) {
        throw new Exception("Error al preparar la actualización de profesional: " . $conexion->error);
    }

    // Usar call_user_func_array para bind_param con un array dinámico
    call_user_func_array([$stmt_profesional, 'bind_param'], array_merge([$types], $params));

    if (!$stmt_profesional->execute()) {
        throw new Exception("Error al ejecutar la actualización de profesional: " . $stmt_profesional->error);
    }
    $stmt_profesional->close();

    // 7. Commit la transacción si todo fue exitoso
    $conexion->commit();
    $response['status'] = 'success';
    $response['message'] = 'Perfil del especialista actualizado correctamente.';

} catch (Exception $e) {
    // 8. Rollback la transacción en caso de error
    $conexion->rollback();
    error_log("Error en update_specialist_profile.php: " . $e->getMessage());
    $response['message'] = 'Error al actualizar el perfil: ' . $e->getMessage();
} finally {
    // 9. Cerrar la conexión
    $conexion->close();
}

echo json_encode($response);
?>