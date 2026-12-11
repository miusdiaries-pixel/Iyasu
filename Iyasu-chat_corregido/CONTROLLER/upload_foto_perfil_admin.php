<?php
// CONTROLLER/upload_foto_perfil_admin.php
session_start();
header('Content-Type: application/json');
require_once 'conexion.php';

$response = ['status' => 'error', 'message' => ''];

// 1. Verificar autenticación como administrador
if (!isset($_SESSION['admin']) || !isset($_SESSION['admin']['id_usuario'])) {
    // Debug: mostrar qué hay en la sesión
    error_log("DEBUG - Sesión admin: " . print_r($_SESSION['admin'] ?? 'No existe', true));
    error_log("DEBUG - Sesión completa: " . print_r($_SESSION, true));
    
    $response['message'] = 'Administrador no autenticado o ID no encontrado.';
    echo json_encode($response);
    exit();
}

$id_admin = $_SESSION['admin']['id_usuario'];

// 2. Verificar archivo
if (empty($_FILES['foto_perfil']) || $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_OK) {
    $response['message'] = 'Error al subir archivo. Código: ' . $_FILES['foto_perfil']['error'];
    echo json_encode($response);
    exit();
}

$file = $_FILES['foto_perfil'];

// 3. Validaciones
$allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
$maxFileSize = 5 * 1024 * 1024; // 5MB

// Verificar tipo de archivo
$fileType = mime_content_type($file['tmp_name']);
if (!in_array($fileType, $allowedTypes)) {
    $response['message'] = 'Solo se permiten imágenes JPEG, PNG, JPG y GIF. Tipo recibido: ' . $fileType;
    echo json_encode($response);
    exit();
}

// Verificar tamaño
if ($file['size'] > $maxFileSize) {
    $response['message'] = 'El archivo es muy grande (máx. 5MB).';
    echo json_encode($response);
    exit();
}

// 4. Configurar rutas - usar rutas relativas CONSISTENTES con tu estructura
// Asegurar que las rutas sean consistentes con tu proyecto
$base_path = '/Iyasu-chat_corregido';
$uploadDir = $_SERVER['DOCUMENT_ROOT'] . $base_path . '/ASSETS/UPLOADS/PROFILE_PICS/';
$webRelativeUrl = $base_path . '/ASSETS/UPLOADS/PROFILE_PICS/';

// Crear directorio si no existe
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        $response['message'] = 'No se pudo crear el directorio de uploads.';
        echo json_encode($response);
        exit();
    }
}

// 5. Generar nombre único
$fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$newFileName = 'admin_' . $id_admin . '_' . time() . '.' . $fileExtension;
$uploadPath = $uploadDir . $newFileName;
$frontendUrl = $webRelativeUrl . $newFileName;

// 6. Mover archivo
if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    
    // 7. Actualizar base de datos
    try {
        // Obtener foto anterior
        $stmt_old = $conexion->prepare("SELECT foto_perfil_url FROM usuario WHERE id_usuario = ?");
        $stmt_old->bind_param("i", $id_admin);
        $stmt_old->execute();
        $old_photo_data = $stmt_old->get_result()->fetch_assoc();
        $old_photo_url = $old_photo_data ? $old_photo_data['foto_perfil_url'] : null;
        $stmt_old->close();

        // Actualizar con la nueva URL
        $stmt = $conexion->prepare("UPDATE usuario SET foto_perfil_url = ? WHERE id_usuario = ?");
        $stmt->bind_param("si", $frontendUrl, $id_admin);
        
        if ($stmt->execute()) {
            $response['status'] = 'success';
            $response['message'] = 'Foto actualizada correctamente';
            $response['url'] = $frontendUrl;
            
            // Actualizar también en la sesión
            $_SESSION['admin']['foto_perfil_url'] = $frontendUrl;
            
            // Eliminar foto anterior si existe y no es la predeterminada
            $default_url = $base_path . '/ASSETS/IMG/Foto predeterminada.png';
            if ($old_photo_url && $old_photo_url !== $default_url) {
                // Construir ruta completa para eliminar el archivo anterior
                $old_photo_path = $_SERVER['DOCUMENT_ROOT'] . $old_photo_url;
                if (file_exists($old_photo_path)) {
                    unlink($old_photo_path);
                }
            }
            
        } else {
            throw new Exception("No se pudo actualizar la base de datos: " . $stmt->error);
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
    $response['message'] = 'Error al guardar el archivo en el servidor. Verifique permisos del directorio.';
    error_log("Error al mover archivo. Upload dir: " . $uploadDir);
    error_log("Permisos del directorio: " . substr(sprintf('%o', fileperms($uploadDir)), -4));
}

echo json_encode($response);
?>