<?php
// CONTROLLER/upload_foto_perfil.php
session_start();
header('Content-Type: application/json');
require_once 'conexion.php';

$response = ['status' => 'error', 'message' => ''];

// 1. Verificar autenticación
if (!isset($_SESSION['id_paciente'])) {
    $response['message'] = 'Usuario no autenticado.';
    echo json_encode($response);
    exit();
}

$id_paciente_usuario = $_SESSION['id_paciente'];

// 2. Verificar archivo
if (empty($_FILES['foto_perfil']) || $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_OK) {
    $response['message'] = 'Error al subir archivo.';
    echo json_encode($response);
    exit();
}

$file = $_FILES['foto_perfil'];

// 3. Validaciones
$allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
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

// 4. RUTAS CORRECTAS PARA Iyasu-chat_corregido/
// Ruta ABSOLUTA en el servidor
$uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/Iyasu-chat_corregido/ASSETS/UPLOADS/PROFILE_PICS/';

// Ruta RELATIVA para el navegador (desde la raíz del dominio)
$webRelativeUrl = '/Iyasu-chat_corregido/ASSETS/UPLOADS/PROFILE_PICS/';

// Crear directorio si no existe
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// 5. Generar nombre único
$fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$newFileName = $id_paciente_usuario . '_' . time() . '.' . $fileExtension;
$uploadPath = $uploadDir . $newFileName;

// URL completa para el frontend (IMPORTANTE: empieza con /)
$frontendUrl = $webRelativeUrl . $newFileName;

// 6. Mover archivo
if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    
    // 7. Actualizar base de datos
    try {
        // Obtener foto anterior
        $stmt_old = $conexion->prepare("SELECT foto_perfil_url FROM usuario WHERE id_usuario = ?");
        $stmt_old->bind_param("i", $id_paciente_usuario);
        $stmt_old->execute();
        $old_photo_data = $stmt_old->get_result()->fetch_assoc();
        $old_photo_url = $old_photo_data ? $old_photo_data['foto_perfil_url'] : null;
        $stmt_old->close();

        // Actualizar con la NUEVA URL (absoluta desde raíz)
        $stmt = $conexion->prepare("UPDATE usuario SET foto_perfil_url = ? WHERE id_usuario = ?");
        $stmt->bind_param("si", $frontendUrl, $id_paciente_usuario);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $response['status'] = 'success';
            $response['message'] = 'Foto actualizada correctamente';
            $response['url'] = $frontendUrl;
            
            // Eliminar foto anterior si existe y no es la predeterminada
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
        // Eliminar archivo subido si falló la BD
        if (file_exists($uploadPath)) {
            unlink($uploadPath);
        }
    }
} else {
    $response['message'] = 'Error al guardar el archivo en el servidor.';
}

echo json_encode($response);
?>