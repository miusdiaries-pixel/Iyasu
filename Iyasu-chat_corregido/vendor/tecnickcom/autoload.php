<?php
// vendor/autoload.php - Autoload manual para TCPDF
function loadTCPDF($class) {
    if (strpos($class, 'TCPDF') !== false) {
        require_once __DIR__ . '/tecnickcom/tcpdf/tcpdf.php';
    }
}
spl_autoload_register('loadTCPDF');
?>