<?php
header('Content-Type: application/json');

require_once 'conexion.php'; // Asegúrate de que la ruta a tu conexión sea correcta

$response = ['status' => 'error', 'message' => ''];

// Obtener los datos enviados por la solicitud POST en formato JSON
$data = json_decode(file_get_contents('php://input'), true);

// Validar que se recibieron todos los datos esperados
if (!isset($data['id_usuario'], $data['nombre'], $data['email'], $data['cargo'], $data['estado'])) {
    $response['message'] = 'Datos incompletos para editar el administrador.';
    echo json_encode($response);
    exit;
}

$id_usuario = (int)$data['id_usuario'];
$nickname = trim($data['nombre']); // Mapea a 'nickname' en tabla 'usuario' y 'nombres' en 'administrador'
$email = trim($data['email']);
$cargo = trim($data['cargo']);
$estado = trim($data['estado']);

// Validaciones básicas de los datos
if (empty($nickname) || empty($email) || empty($cargo) || empty($estado)) {
    $response['message'] = 'Todos los campos son obligatorios.';
    echo json_encode($response);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response['message'] = 'Formato de correo electrónico inválido.';
    echo json_encode($response);
    exit;
}

// Iniciar una transacción para asegurar la consistencia en ambas tablas
mysqli_begin_transaction($conexion);

try {
    // 1. Actualizar la tabla 'usuario'
    $stmt_user = mysqli_prepare($conexion, "UPDATE usuario SET nickname = ?, correo_electronico = ?, estado = ? WHERE id_usuario = ? AND rol = 'administrador'");
    if (!$stmt_user) {
        throw new Exception('Error al preparar la consulta de usuario: ' . mysqli_error($conexion));
    }
    mysqli_stmt_bind_param($stmt_user, "sssi", $nickname, $email, $estado, $id_usuario);
    if (!mysqli_stmt_execute($stmt_user)) {
        throw new Exception('Error al actualizar el usuario: ' . mysqli_stmt_error($stmt_user));
    }
    mysqli_stmt_close($stmt_user);

    // 2. Obtener el 'documento' del usuario para actualizar la tabla 'administrador'
    // Necesitamos el documento para el WHERE de la tabla administrador si está indexado por él
    $stmt_get_doc = mysqli_prepare($conexion, "SELECT documento FROM usuario WHERE id_usuario = ?");
    if (!$stmt_get_doc) {
        throw new Exception('Error al preparar la consulta para obtener documento: ' . mysqli_error($conexion));
    }
    mysqli_stmt_bind_param($stmt_get_doc, "i", $id_usuario);
    mysqli_stmt_execute($stmt_get_doc);
    mysqli_stmt_bind_result($stmt_get_doc, $documento_admin);
    mysqli_stmt_fetch($stmt_get_doc);
    mysqli_stmt_close($stmt_get_doc);

    if (empty($documento_admin)) {
        throw new Exception('No se encontró el documento para el administrador con ID: ' . $id_usuario);
    }

    // 3. Actualizar la tabla 'administrador'
    // Asumo que 'nombres' en la tabla 'administrador' se actualiza con el 'nickname' del usuario.
    // También asumo que la tabla 'administrador' está relacionada con la tabla 'usuario' por el campo 'documento'.
    // Si tienes un 'id_administrador' o un 'id_usuario' directamente en 'administrador' como PK, ajusta el WHERE.
    $stmt_admin = mysqli_prepare($conexion, "UPDATE administrador SET nombres = ?, cargo = ? WHERE documento = ?");
    if (!$stmt_admin) {
        throw new Exception('Error al preparar la consulta de administrador: ' . mysqli_error($conexion));
    }
    // Asumo 'documento' es un entero, si es varchar usa "ssis"
    mysqli_stmt_bind_param($stmt_admin, "ssi", $nickname, $cargo, $documento_admin);
    if (!mysqli_stmt_execute($stmt_admin)) {
        throw new Exception('Error al actualizar el administrador: ' . mysqli_stmt_error($stmt_admin));
    }
    mysqli_stmt_close($stmt_admin);

    mysqli_commit($conexion); // Confirmar la transacción
    $response['status'] = 'success';
    $response['message'] = 'Administrador actualizado exitosamente.';

} catch (Exception $e) {
    mysqli_rollback($conexion); // Deshacer la transacción si algo falla
    $response['message'] = 'Error de base de datos: ' . $e->getMessage();
} finally {
    if (isset($conexion)) {
        mysqli_close($conexion);
    }
}

echo json_encode($response);
?>