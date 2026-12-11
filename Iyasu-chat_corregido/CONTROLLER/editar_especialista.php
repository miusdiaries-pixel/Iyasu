<?php
// CONTROLLER/editar_especialista.php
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
    $nickname = $input['nickname'] ?? '';
    $email = $input['email'] ?? '';
    $tipoDocumento = $input['tipoDocumento'] ?? '';
    $numeroDocumento = $input['numeroDocumento'] ?? '';
    $estado = $input['estado'] ?? '';

    $nombres = $input['nombres'] ?? null;
    $apellidos = $input['apellidos'] ?? null;
    $domicilio = $input['domicilio'] ?? null;
    $telefono = ($input['telefono'] !== '' && $input['telefono'] !== null) ? $input['telefono'] : null;
    $especialidad = $input['especialidad'] ?? null;
    $cargo = $input['cargo'] ?? null;
    $jornada = $input['jornada'] ?? null;
    $num_licencia = ($input['num_licencia'] !== '' && $input['num_licencia'] !== null) ? $input['num_licencia'] : null;


    if (empty($id) || empty($nickname) || empty($email) || empty($tipoDocumento) || empty($numeroDocumento) || empty($estado)) {
        throw new Exception('Los campos básicos del usuario (nickname, email, tipo y número de documento, estado) son obligatorios.');
    }

    $pdo->beginTransaction();

    // Actualizar tabla 'usuario'
    $stmt_user = $pdo->prepare("
        UPDATE usuario
        SET nickname = :nickname, correo_electronico = :email, tipo_documento = :tipo_documento, documento = :documento, estado = :estado
        WHERE id_usuario = :id AND rol = 'profesional'
    ");
    $stmt_user->execute([
        ':nickname' => $nickname,
        ':email' => $email,
        ':tipo_documento' => $tipoDocumento,
        ':documento' => $numeroDocumento,
        ':estado' => $estado,
        ':id' => $id
    ]);

    // Actualizar tabla 'profesional'
    $stmt_profesional = $pdo->prepare("
        UPDATE profesional
        SET nombres = :nombres, apellidos = :apellidos, domicilio = :domicilio, telefono = :telefono,
            especialidad = :especialidad, cargo = :cargo, jornada = :jornada, num_licencia = :num_licencia
        WHERE id_usuario = :id_usuario
    ");
    $stmt_profesional->execute([
        ':nombres' => $nombres,
        ':apellidos' => $apellidos,
        ':domicilio' => $domicilio,
        ':telefono' => $telefono,
        ':especialidad' => $especialidad,
        ':cargo' => $cargo,
        ':jornada' => $jornada,
        ':num_licencia' => $num_licencia,
        ':id_usuario' => $id
    ]);

    $pdo->commit();
    $response['status'] = 'success';
    $response['message'] = 'Especialista actualizado exitosamente.';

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