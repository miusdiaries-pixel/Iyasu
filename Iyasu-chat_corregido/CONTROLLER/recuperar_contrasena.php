<?php
$correo = $_POST['email'];

if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo "Se ha enviado un enlace de recuperación a $correo (simulado)";
} else {
    echo "Correo inválido";
}
?>
