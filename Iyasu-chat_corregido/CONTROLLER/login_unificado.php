<?php
// Iniciar la sesión al principio de todo.
session_start();

// Incluir el archivo de conexión a la base de datos.
require_once("conexion.php");

// 1. Verificar que la solicitud sea por método POST.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    // Si no es POST, redirigir o mostrar un error.
    exit("Acceso no permitido.");
}

// 2. Recoger y validar los datos del formulario.
$tipoDocumento = $_POST["tipoDocumento"] ?? '';
$documento = $_POST["numeroDocumento"] ?? '';
$contrasena = $_POST["password"] ?? '';

if (empty($tipoDocumento) || empty($documento) || empty($contrasena)) {
    // Manejar error de campos vacíos.
    // Redirigir con un mensaje de error.
    header("Location: ../VIEW/Iyasu6.php?error=campos_vacios");
    exit();
}

// 3. Preparar la consulta para buscar al usuario.
// Solo necesitamos consultar la tabla 'usuario' para la autenticación inicial.
$sql = "SELECT id_usuario, documento, contrasena, rol, estado FROM usuario WHERE tipo_documento = ? AND documento = ?";

$stmt = $conexion->prepare($sql);
if (!$stmt) {
    // Error en la preparación de la consulta
    // En un entorno de producción, podrías loggear este error y mostrar uno genérico al usuario.
    exit("Error del servidor. Por favor, intente más tarde.");
}

$stmt->bind_param("ss", $tipoDocumento, $documento);
$stmt->execute();
$resultado = $stmt->get_result();

// 4. Verificar si el usuario existe.
if ($resultado->num_rows === 1) {
    $usuario = $resultado->fetch_assoc();

    // 5. Verificar la contraseña usando password_verify().
    // Esto compara la contraseña ingresada con el hash guardado en la BD.
    if (password_verify($contrasena, $usuario['contrasena'])) {
        
        // Verificar si la cuenta está activa.
        if ($usuario['estado'] !== 'activo') {
            header("Location: ../VIEW/Iyasu6.php?error=cuenta_inactiva");
            exit();
        }

        // 6. La contraseña es correcta. Regenerar ID de sesión por seguridad.
        session_regenerate_id(true);

        // Guardar información esencial base en la sesión.

        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['documento_usr'] = $usuario['documento']; 
        $_SESSION['rol'] = $usuario['rol'];

        // 7. Redirigir según el rol del usuario y cargar datos específicos.
        switch ($usuario['rol']) {
            case 'paciente':
                // Obtener id_paciente y otros datos si los necesitas para la sesión del paciente
                $sql_paciente_data = "SELECT id_usuario, nombres, apellidos FROM paciente WHERE id_usuario = ?";
                $stmt_paciente_data = $conexion->prepare($sql_paciente_data);
                if ($stmt_paciente_data) {
                    $stmt_paciente_data->bind_param("i", $usuario['id_usuario']);
                    $stmt_paciente_data->execute();
                    $result_paciente_data = $stmt_paciente_data->get_result();
                    if ($result_paciente_data->num_rows === 1) {
                        $paciente_info = $result_paciente_data->fetch_assoc();
                        $_SESSION['id_paciente'] = $paciente_info['id_usuario']; // id_usuario de la tabla paciente
                        $_SESSION['paciente_nombre'] = $paciente_info['nombres']; // Ejemplo de dato adicional
                        $_SESSION['paciente_apellido'] = $paciente_info['apellidos']; // Ejemplo de dato adicional
                    }
                    $stmt_paciente_data->close();
                }
                header("Location: ../VIEW/Iyasu7.php");
                exit();
            case 'profesional':
                // Obtener id_profesional y otros datos para la sesión del profesional
                $sql_profesional_data = "SELECT id_usuario, nombres, apellidos, especialidad FROM profesional WHERE id_usuario = ?"; // Cambiado de id_profesional a id_usuario
                $stmt_profesional_data = $conexion->prepare($sql_profesional_data);
                if ($stmt_profesional_data) {
                    $stmt_profesional_data->bind_param("i", $usuario['id_usuario']);
                    $stmt_profesional_data->execute();
                    $result_profesional_data = $stmt_profesional_data->get_result();
                    if ($result_profesional_data->num_rows === 1) {
                        $profesional_info = $result_profesional_data->fetch_assoc();
                        $_SESSION['id_profesional'] = $profesional_info['id_usuario']; // Cambiado de id_profesional a id_usuario
                        $_SESSION['profesional_nombre'] = $profesional_info['nombres']; // Ejemplo de dato adicional
                        $_SESSION['profesional_apellido'] = $profesional_info['apellidos']; // Ejemplo de dato adicional
                        $_SESSION['profesional_especialidad'] = $profesional_info['especialidad']; // Ejemplo de dato adicional
                    }
                    $stmt_profesional_data->close();
                }
                header("Location: ../VIEW/Iyasu10.php");
                exit();
            case 'administrador':
    // Obtener el nombre del administrador para la sesión 'admin'
    $sql_admin_data = "SELECT nombres FROM administrador WHERE id_usuario = ?";
    $stmt_admin_data = $conexion->prepare($sql_admin_data);
    if ($stmt_admin_data) {
        $stmt_admin_data->bind_param("i", $usuario['id_usuario']);
        $stmt_admin_data->execute();
        $result_admin_data = $stmt_admin_data->get_result();
        if ($result_admin_data->num_rows === 1) {
            $admin_info = $result_admin_data->fetch_assoc();
            // GUARDAR TODOS LOS DATOS NECESARIOS INCLUYENDO EL ID_USUARIO
            $_SESSION['admin'] = [
                'id_usuario' => $usuario['id_usuario'], // ¡ESTO ES LO QUE FALTA!
                'nombre' => $admin_info['nombres'],
                'documento' => $usuario['documento'],
                'rol' => $usuario['rol']
            ];
        }
        $stmt_admin_data->close();
    }
    header("Location: ../VIEW/Iyasu13.php");
    exit();
            default:
                // Rol desconocido, manejar como error y redirigir al login.
                header("Location: ../VIEW/Iyasu6.php?error=rol_invalido");
                exit();
        }

    } else {
        // Contraseña incorrecta.
        header("Location: ../VIEW/Iyasu6.php?error=credenciales_invalidas");
        exit();
    }

} else {
    // Usuario no encontrado.
    header("Location: ../VIEW/Iyasu6.php?error=credenciales_invalidas");
    exit();
}

// Cerrar las declaraciones y la conexión a la base de datos.
// Nota: Las declaraciones preparadas dentro del switch ya se cierran individualmente.
// Si la ejecución llega aquí, significa que no se ha redireccionado aún, lo cual
// en este script no debería ocurrir si el login es exitoso o falla con redirección.
// Asegúrate de que esta línea se ejecute solo si es necesario o si no hay redirecciones.
// En este caso, como hay muchos exit() y header(), esta línea podría no alcanzarse.
// $stmt->close(); 
// $conexion->close(); // Si la conexión se maneja globalmente, podría ser necesario aquí.
?>