<?php
// CONTROLLER/editar_paciente.php
header('Content-Type: application/json');

$host = 'localhost';
$db = 'Iyasu';
$user = 'root';
$pass = '';

$response = ['status' => 'error', 'message' => ''];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $input = json_decode(file_get_contents('php://input'), true);

    $id = $input['id'] ?? null;
    $nickname = trim($input['nickname'] ?? '');
    $email = trim($input['email'] ?? '');
    $tipoDocumento = trim($input['tipoDocumento'] ?? '');
    $numeroDocumento = trim($input['numeroDocumento'] ?? '');
    $estado = trim($input['estado'] ?? '');

    $nombres = trim($input['nombres'] ?? '');
    $apellidos = trim($input['apellidos'] ?? '');
    $fecha_nacimiento = $input['fecha_nacimiento'] ?? null; // Si viene vacío o null, se mantiene null
    $telefono = ($input['telefono'] !== '' && $input['telefono'] !== null) ? $input['telefono'] : null;
    $curso = ($input['curso'] !== '' && $input['curso'] !== null) ? $input['curso'] : null;
    $jornada = trim($input['jornada'] ?? '');
    $domicilio = trim($input['domicilio'] ?? '');
    $nombre_acudiente = trim($input['nombre_acudiente'] ?? '');
    $telefono_acudiente = ($input['telefono_acudiente'] !== '' && $input['telefono_acudiente'] !== null) ? $input['telefono_acudiente'] : null;

    // Convertir cadenas vacías a NULL para campos que lo permiten y deberían serlo en la DB
    $nombres = empty($nombres) ? null : $nombres;
    $apellidos = empty($apellidos) ? null : $apellidos;
    $jornada = empty($jornada) ? null : $jornada;
    $domicilio = empty($domicilio) ? null : $domicilio;
    $nombre_acudiente = empty($nombre_acudiente) ? null : $nombre_acudiente;

    // --- Validaciones Obligatorias ---
    if (empty($id) || empty($nickname) || empty($email) || empty($tipoDocumento) || empty($numeroDocumento) || empty($estado)) {
        throw new Exception('Los campos básicos del usuario (nickname, email, tipo y número de documento, estado) son obligatorios.');
    }

    // --- Validaciones Específicas de Paciente ---
    if ($curso !== null) {
        if (!is_numeric($curso) || $curso < 8 || $curso > 11) {
            throw new Exception('El campo "Curso" debe ser un número entre 8 y 11.');
        }
    }

    $jornadas_validas = ['Mañana', 'Tarde', 'Fines de Semana'];
    if ($jornada !== null && !in_array($jornada, $jornadas_validas)) {
        throw new Exception('El campo "Jornada" debe ser "Mañana", "Tarde" o "Fines de Semana".');
    }

    $pdo->beginTransaction();

    // Actualizar tabla 'usuario'
    $stmt_user = $pdo->prepare("
        UPDATE usuario
        SET nickname = :nickname, correo_electronico = :email, tipo_documento = :tipo_documento, documento = :documento, estado = :estado
        WHERE id_usuario = :id AND rol = 'paciente'
    ");
    $stmt_user->execute([
        ':nickname' => $nickname,
        ':email' => $email,
        ':tipo_documento' => $tipoDocumento,
        ':documento' => $numeroDocumento,
        ':estado' => $estado,
        ':id' => $id
    ]);

    // Actualizar tabla 'paciente'
    // Se elimina 'edad' de la actualización de la base de datos
    $stmt_paciente = $pdo->prepare("
        UPDATE paciente
        SET nombres = :nombres, apellidos = :apellidos, fecha_nacimiento = :fecha_nacimiento,
            telefono = :telefono, curso = :curso, jornada = :jornada, domicilio = :domicilio,
            nombre_acudiente = :nombre_acudiente, telefono_acudiente = :telefono_acudiente
        WHERE id_usuario = :id_usuario
    ");
    $stmt_paciente->execute([
        ':nombres' => $nombres,
        ':apellidos' => $apellidos,
        ':fecha_nacimiento' => $fecha_nacimiento, // Ya es null si viene vacío
        ':telefono' => $telefono,
        ':curso' => $curso,
        ':jornada' => $jornada,
        ':domicilio' => $domicilio,
        ':nombre_acudiente' => $nombre_acudiente,
        ':telefono_acudiente' => $telefono_acudiente,
        ':id_usuario' => $id
    ]);

    $pdo->commit();
    $response['status'] = 'success';
    $response['message'] = 'Paciente actualizado exitosamente.';

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() == '23000') {
        $response['message'] = 'El correo electrónico o el número de documento ya están registrados para otro usuario.';
    } else {
        $response['message'] = 'Error de base de datos: ' . $e->getMessage();
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>