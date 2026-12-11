<?php
// logout.php - Cierra sesión del administrador y redirige al login

session_start();
session_unset();      // Elimina todas las variables de sesión
session_destroy();    // Destruye la sesión

header("Location: ../VIEW/Iyasu6.php"); // Redirige al login del admin
exit;
