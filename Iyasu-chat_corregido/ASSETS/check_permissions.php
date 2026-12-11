<?php
$folder_path = '../ASSETS/UPLOADS/PROFILE_PICS/';

if (is_dir($folder_path)) {
    if (is_writable($folder_path)) {
        echo "✅ La carpeta **$folder_path** tiene permisos de escritura (Writable).";
    } else {
        echo "❌ La carpeta **$folder_path** NO tiene permisos de escritura (Not Writable). ¡Debes cambiar los permisos a 755 o 777!";
    }
} else {
    echo "⚠️ La carpeta **$folder_path** no existe. Asegúrate de crearla primero.";
}
?>