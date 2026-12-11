<?php
// CONTROLLER/upload_foto_perfil_profesional.php
session_start();
header('Content-Type: application/json');
require_once 'conexion.php';

$response = ['status' => 'error', 'message' => ''];

if (!isset($_SESSION['id_profesional'])) {
    $response['message'] = 'Profesional no autenticado.';
    echo json_encode($response);
    exit();
}

$id_profesional = $_SESSION['id_profesional'];

if (empty($_FILES['foto_perfil']) || $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_OK) {
    $response['message'] = 'Error al subir archivo.';
    echo json_encode($response);
    exit();
}

$file = $_FILES['foto_perfil'];
$allowedTypes = ['image/jpeg', 'image/png'];
$maxFileSize = 5 * 1024 * 1024;

$fileType = mime_content_type($file['tmp_name']);
if (!in_array($fileType, $allowedTypes)) {
    $response['message'] = 'Solo se permiten JPEG y PNG.';
    echo json_encode($response);
    exit();
}

if ($file['size'] > $maxFileSize) {
    $response['message'] = 'El archivo es muy grande (máx. 5MB).';
    echo json_encode($response);
    exit();
}

$uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/Iyasu-chat_corregido/ASSETS/UPLOADS/PROFILE_PICS/';
$webRelativeUrl = '/Iyasu-chat_corregido/ASSETS/UPLOADS/PROFILE_PICS/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$newFileName = 'prof_' . $id_profesional . '_' . time() . '.' . $fileExtension;
$uploadPath = $uploadDir . $newFileName;
$frontendUrl = $webRelativeUrl . $newFileName;

if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    try {
        $stmt_old = $conexion->prepare("SELECT foto_perfil_url FROM usuario WHERE id_usuario = ?");
        $stmt_old->bind_param("i", $id_profesional);
        $stmt_old->execute();
        $old_photo_data = $stmt_old->get_result()->fetch_assoc();
        $old_photo_url = $old_photo_data ? $old_photo_data['foto_perfil_url'] : null;
        $stmt_old->close();

        $stmt = $conexion->prepare("UPDATE usuario SET foto_perfil_url = ? WHERE id_usuario = ?");
        $stmt->bind_param("si", $frontendUrl, $id_profesional);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $response['status'] = 'success';
            $response['message'] = 'Foto actualizada correctamente';
            $response['url'] = $frontendUrl;
            
            $default_url = '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png';
            if ($old_photo_url && $old_photo_url !== $default_url) {
                $old_photo_path = $_SERVER['DOCUMENT_ROOT'] . $old_photo_url;
                if (file_exists($old_photo_path)) {
                    unlink($old_photo_path);
                }
            }
        } else {
            throw new Exception("No se pudo actualizar la base de datos");
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $response['message'] = 'Error en base de datos: ' . $e->getMessage();
        if (file_exists($uploadPath)) {
            unlink($uploadPath);
        }
    }
} else {
    $response['message'] = 'Error al guardar el archivo en el servidor.';
}

echo json_encode($response);
?>