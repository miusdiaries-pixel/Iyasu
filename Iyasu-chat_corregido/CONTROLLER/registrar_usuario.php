<?php
// registrar_usuario.php
header('Content-Type: application/json');

$host = 'localhost';
$db = 'Iyasu';
$user = 'root';
$pass = '';

$response = ['status' => 'error', 'message' => ''];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Obtener los datos enviados desde el frontend
    $input = json_decode(file_get_contents('php://input'), true);

    $nickname = $input['nickname'] ?? '';
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    $rol = $input['rol'] ?? '';
    $tipoDocumento = $input['tipoDocumento'] ?? '';
    $numeroDocumento = $input['numeroDocumento'] ?? '';

    // Validaciones básicas (puedes añadir más si es necesario)
    if (empty($nickname)) {
        throw new Exception('El nickname es obligatorio.');
    }
    if (empty($email)) {
        throw new Exception('El correo electrónico es obligatorio.');
    }
    if (empty($password)) {
        throw new Exception('La contraseña es obligatoria.');
    }
    if (empty($rol)) {
        throw new Exception('El rol es obligatorio.');
    }
    if (empty($tipoDocumento)) {
        throw new Exception('El tipo de documento es obligatorio.');
    }
    if (empty($numeroDocumento)) {
        throw new Exception('El número de documento es obligatorio.');
    }

    // Validar tipo de documento (basado en la lógica de JS)
    // Se asume que 'PA' en HTML es 'PP' en PHP o viceversa, usaré 'PA' por consistencia con el HTML.
    if (!in_array($tipoDocumento, ['CC', 'TI', 'CE', 'PA', 'RC', 'PEP', 'Otro'])) {
        throw new Exception('Tipo de documento no válido.');
    }

    // Validar formato de documento numérico
    if (!preg_match('/^[0-9]+$/', $numeroDocumento)) {
        throw new Exception('El número de documento solo debe contener dígitos.');
    }
    // Considera si necesitas validación de longitud específica en PHP también,
    // o si confías en la validación del frontend y los constraints de la DB.

    // Hashear la contraseña
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $pdo->beginTransaction(); // Iniciar una transacción

    // 1. Insertar en la tabla 'usuario'
    $stmt_user = $pdo->prepare("
        INSERT INTO usuario (documento, tipo_documento, correo_electronico, contrasena, nickname, rol, estado)
        VALUES (:documento, :tipo_documento, :correo_electronico, :contrasena, :nickname, :rol, 'activo')
    ");
    $stmt_user->execute([
        ':documento' => $numeroDocumento,
        ':tipo_documento' => $tipoDocumento,
        ':correo_electronico' => $email,
        ':contrasena' => $hashed_password,
        ':nickname' => $nickname,
        ':rol' => $rol
    ]);

    $id_usuario = $pdo->lastInsertId(); // Obtener el ID del usuario recién insertado

    // 2. Insertar en la tabla de rol específica
    switch ($rol) {
        case 'paciente':
            $stmt_paciente = $pdo->prepare("
                INSERT INTO paciente (id_usuario, nombres, apellidos, fecha_nacimiento, edad, telefono, curso, jornada, domicilio, nombre_acudiente, telefono_acudiente)
                VALUES (:id_usuario, :nombres, :apellidos, :fecha_nacimiento, :edad, :telefono, :curso, :jornada, :domicilio, :nombre_acudiente, :telefono_acudiente)
            ");
            $stmt_paciente->execute([
                ':id_usuario' => $id_usuario,
                ':nombres' => $input['nombres'] ?? null,
                ':apellidos' => $input['apellidos'] ?? null,
                ':fecha_nacimiento' => $input['fecha_nacimiento'] ?? null,
                ':edad' => ($input['edad'] !== '' && $input['edad'] !== null) ? $input['edad'] : null, // Convertir cadena vacía a null para números
                ':telefono' => ($input['telefono'] !== '' && $input['telefono'] !== null) ? $input['telefono'] : null,
                ':curso' => ($input['curso'] !== '' && $input['curso'] !== null) ? $input['curso'] : null,
                ':jornada' => $input['jornada'] ?? null,
                ':domicilio' => $input['domicilio'] ?? null,
                ':nombre_acudiente' => $input['nombre_acudiente'] ?? null,
                ':telefono_acudiente' => ($input['telefono_acudiente'] !== '' && $input['telefono_acudiente'] !== null) ? $input['telefono_acudiente'] : null
            ]);
            break;
        case 'profesional':
            $stmt_profesional = $pdo->prepare("
                INSERT INTO profesional (id_usuario, nombres, apellidos, domicilio, telefono, especialidad, cargo, jornada, num_licencia)
                VALUES (:id_usuario, :nombres, :apellidos, :domicilio, :telefono, :especialidad, :cargo, :jornada, :num_licencia)
            ");
            $stmt_profesional->execute([
                ':id_usuario' => $id_usuario,
                ':nombres' => $input['nombres'] ?? null,
                ':apellidos' => $input['apellidos'] ?? null,
                ':domicilio' => $input['domicilio'] ?? null,
                ':telefono' => ($input['telefono'] !== '' && $input['telefono'] !== null) ? $input['telefono'] : null,
                ':especialidad' => $input['especialidad'] ?? null,
                ':cargo' => $input['cargo'] ?? null,
                ':jornada' => $input['jornada'] ?? null,
                ':num_licencia' => ($input['num_licencia'] !== '' && $input['num_licencia'] !== null) ? $input['num_licencia'] : null
            ]);
            break;
        case 'administrador':
            $stmt_admin = $pdo->prepare("
                INSERT INTO administrador (id_usuario, nombres, apellidos, cargo)
                VALUES (:id_usuario, :nombres, :apellidos, :cargo)
            ");
            $stmt_admin->execute([
                ':id_usuario' => $id_usuario,
                ':nombres' => $input['nombres'] ?? null,
                ':apellidos' => $input['apellidos'] ?? null,
                ':cargo' => $input['cargo'] ?? null
            ]);
            break;
        default:
            // Esto no debería ocurrir si el frontend valida bien el rol
            throw new Exception('Rol de usuario no válido.');
    }

    $pdo->commit(); // Confirmar la transacción
    $response['status'] = 'success';
    $response['message'] = 'Usuario registrado exitosamente como ' . $rol . '.';

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack(); // Revertir la transacción si algo falla
    }
    // Para errores específicos, como email o documento duplicado
    if ($e->getCode() == '23000') { // Código de error SQLSTATE para violación de unicidad
        $response['message'] = 'El correo electrónico o el número de documento ya están registrados.';
    } else {
        $response['message'] = 'Error al registrar usuario: ' . $e->getMessage();
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>