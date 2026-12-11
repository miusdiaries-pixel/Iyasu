<?php
// CONTROLLER/update_perfil_paciente.php
session_start();
header('Content-Type: application/json');
require_once 'conexion.php'; // Incluye tu archivo de conexión a mysqli

$response = ['status' => 'error', 'message' => ''];

if (!isset($_SESSION['id_paciente'])) {
    $response['message'] = 'Usuario no autenticado como paciente.';
    echo json_encode($response);
    exit();
}

$id_paciente_usuario = $_SESSION['id_paciente'];

// Recoger datos del POST
$data = json_decode(file_get_contents("php://input"), true);

// 🚨 CORRECCIÓN: Convertir valores vacíos a NULL para la base de datos
$nombres = !empty($data['nombres']) ? $data['nombres'] : '';
$apellidos = !empty($data['apellidos']) ? $data['apellidos'] : '';
$correo_electronico = $data['email'] ?? '';

// Los campos que pueden ser NULL en la BD
$telefono = !empty($data['telefono']) ? $data['telefono'] : null;
$fecha_nacimiento = !empty($data['fecha_nacimiento']) ? $data['fecha_nacimiento'] : null;

// ==========================================================
// 🚨 SOLUCIÓN AL PROBLEMA DE EDAD: Cálculo obligatorio en Backend
// ==========================================================
$edad = null; // Inicializar en NULL

if (!empty($fecha_nacimiento)) {
    try {
        $fecha_nac = new DateTime($fecha_nacimiento);
        $hoy = new DateTime();
        $intervalo = $fecha_nac->diff($hoy);
        
        // Asignar la edad en años (INT)
        $edad = $intervalo->y; 

    } catch (Exception $e) {
        // En caso de error en el formato de fecha, se mantiene $edad como NULL
        error_log("Error al calcular la edad: " . $e->getMessage());
        $edad = null; 
    }
}
// ==========================================================

$domicilio = !empty($data['domicilio']) ? $data['domicilio'] : null;
$curso = !empty($data['curso']) ? $data['curso'] : null;
$jornada = !empty($data['jornada']) ? $data['jornada'] : null;
$nombre_acudiente = !empty($data['nombre_acudiente']) ? $data['nombre_acudiente'] : null;
$telefono_acudiente = !empty($data['telefono_acudiente']) ? !empty($data['telefono_acudiente']) : null; // Corregir lógica: usar el valor original de $data

// Asegurando que el teléfono del acudiente se maneje correctamente
$telefono_acudiente = !empty($data['telefono_acudiente']) ? $data['telefono_acudiente'] : null;


// Validaciones básicas de campos obligatorios
if (empty($nombres) || empty($apellidos) || empty($correo_electronico)) {
    $response['message'] = 'Nombres, apellidos y correo son campos obligatorios.';
    echo json_encode($response);
    exit();
}

if (!isset($conexion) || !$conexion instanceof mysqli) {
    $response['message'] = 'Error de conexión a la base de datos.';
    echo json_encode($response);
    exit();
}

try {
    // 1. Obtener el Correo Electrónico Antiguo para validación
    $stmt_check = $conexion->prepare("SELECT correo_electronico FROM usuario WHERE id_usuario = ?");
    $stmt_check->bind_param("i", $id_paciente_usuario);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $usuario_data = $result_check->fetch_assoc();
    $correo_electronico_antiguo = $usuario_data['correo_electronico'] ?? '';
    $stmt_check->close();

    $actualizar_usuario = false; 
    
    // 2. Lógica de Actualización de Correo (Solo si ha cambiado)
    if ($correo_electronico !== $correo_electronico_antiguo) {
        
        // El correo sí ha cambiado, validamos unicidad
        if (!filter_var($correo_electronico, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'El nuevo correo electrónico no es válido.';
            echo json_encode($response);
            exit();
        }
        
        // A) Verificar si el NUEVO correo ya existe para OTRO usuario
        $stmt_unicidad = $conexion->prepare("SELECT id_usuario FROM usuario WHERE correo_electronico = ? AND id_usuario != ?");
        $stmt_unicidad->bind_param("si", $correo_electronico, $id_paciente_usuario);
        $stmt_unicidad->execute();
        $result_unicidad = $stmt_unicidad->get_result();

        if ($result_unicidad->num_rows > 0) {
            $response['message'] = 'El correo electrónico que intentas usar ya está registrado por otro usuario.';
            echo json_encode($response);
            exit();
        }
        $stmt_unicidad->close();
        
        // B) Marcar para actualizar la tabla 'usuario'
        $actualizar_usuario = true;
    } 

    // 3. Actualizar tabla usuario (solo si el correo cambió)
    if ($actualizar_usuario) {
        $stmt_usuario = $conexion->prepare("UPDATE usuario SET correo_electronico = ? WHERE id_usuario = ?");
        $stmt_usuario->bind_param("si", $correo_electronico, $id_paciente_usuario);
        
        if (!$stmt_usuario->execute()) {
            throw new mysqli_sql_exception('Error al actualizar el correo en la tabla usuario.');
        }
        $stmt_usuario->close();
    }

    // 4. Actualizar tabla paciente (Siempre se actualiza el perfil)
    $sql_paciente = "
        UPDATE paciente SET
            nombres = ?,
            apellidos = ?,
            telefono = ?,
            fecha_nacimiento = ?,
            edad = ?,
            domicilio = ?,
            curso = ?,
            jornada = ?,
            nombre_acudiente = ?,
            telefono_acudiente = ?
        WHERE id_usuario = ?";
        
    $stmt_paciente = $conexion->prepare($sql_paciente);
    
    // 🚨 IMPLEMENTACIÓN DE LA OPCIÓN 2
    // La clave para manejar NULL en mysqli es usar call_user_func_array
    
    // Lista de parámetros (el primer elemento es la cadena de tipos)
    $params = [
        "ssssissssii", // Tipos: 'i' para edad, ya que el cálculo siempre es INT
        $nombres, 
        $apellidos, 
        $telefono, 
        $fecha_nacimiento, 
        $edad, // El valor INT o NULL calculado
        $domicilio,
        $curso, 
        $jornada, 
        $nombre_acudiente, 
        $telefono_acudiente, 
        $id_paciente_usuario
    ];

    // Asegurar que las referencias sean pasadas correctamente para bind_param
    // La función bind_param requiere referencias para todos los parámetros de datos
    $bind_params = [];
    foreach ($params as $key => &$value) {
        $bind_params[] = &$value;
    }

    // Ejecutar bind_param usando call_user_func_array con las referencias
    call_user_func_array([$stmt_paciente, 'bind_param'], $bind_params);
    
    // Fin de la implementación de la Opción 2
    
    $stmt_paciente->execute();
    $stmt_paciente->close();

    $response['status'] = 'success';
    $response['message'] = 'Perfil actualizado exitosamente.';

} catch (mysqli_sql_exception $e) {
    error_log("Error de base de datos en update_perfil_paciente.php: " . $e->getMessage());
    $response['message'] = 'Error de base de datos al actualizar el perfil. Por favor, contacte a soporte.';
} catch (Exception $e) {
    error_log("Error general en update_perfil_paciente.php: " . $e->getMessage());
    $response['message'] = 'Error interno del servidor.';
}

echo json_encode($response);
?>