<?php
session_start();
// Asegúrate de que esta ruta sea correcta para tu archivo de conexión
include_once "conexion.php";

if (!isset($_SESSION['id_profesional'])) {
    die('No autorizado');
}

$id_cita = $_GET['id_cita'] ?? null;
$id_profesional = $_SESSION['id_profesional'];

if (!$id_cita) {
    die('ID de cita no proporcionado');
}

// ✅ RUTA CORREGIDA
require_once __DIR__ . '/../vendor/tecnickcom/tcpdf.php';

// Obtener datos de la historia clínica CORREGIDO
$stmt = $conexion->prepare("
    SELECT hc.*, p.nombres, p.apellidos, p.fecha_nacimiento, 
           prof.nombres as prof_nombres, prof.apellidos as prof_apellidos,
           prof.especialidad, prof.num_licencia
    FROM historias_clinicas hc
    JOIN paciente p ON hc.id_paciente = p.id_usuario
    JOIN profesional prof ON hc.id_profesional = prof.id_usuario
    WHERE hc.id_cita = ? AND hc.id_profesional = ?
");
$stmt->bind_param("ii", $id_cita, $id_profesional);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Historia clínica no encontrada');
}

$historia = $result->fetch_assoc();

// Crear PDF usando TCPDF
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

$pdf->SetCreator('Iyasu Sistema');
$pdf->SetAuthor('Profesional Iyasu');
$pdf->SetTitle('Historia Clínica - ' . $historia['nombres'] . ' ' . $historia['apellidos']);
$pdf->SetHeaderData('', 0, 'Historia Clínica', 'Sistema Iyasu - Psicología');

$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetMargins(15, 25, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(TRUE, 15);

$pdf->AddPage();

// Contenido del PDF CORREGIDO - usando campos reales de tu BD
$html = '
<h1 style="text-align:center;">HISTORIA CLÍNICA - PSICOLOGÍA</h1>
<br>

<h2>DATOS DEL PACIENTE</h2>
<table border="0" cellpadding="4">
    <tr><td><strong>Nombre:</strong></td><td>' . htmlspecialchars($historia['nombres'] . ' ' . $historia['apellidos']) . '</td></tr>
    <tr><td><strong>Fecha de Nacimiento:</strong></td><td>' . htmlspecialchars($historia['fecha_nacimiento']) . '</td></tr>
    <tr><td><strong>Fecha de Consulta:</strong></td><td>' . htmlspecialchars($historia['fecha_consulta']) . '</td></tr>
</table>

<h2>MOTIVO DE CONSULTA</h2>
<p>' . nl2br(htmlspecialchars($historia['motivo_consulta'])) . '</p>';

// Agregar secciones condicionalmente solo si tienen datos
if (!empty($historia['historia_enfermedad_actual'])) {
    $html .= '<h2>HISTORIA DE LA ENFERMEDAD ACTUAL</h2>
    <p>' . nl2br(htmlspecialchars($historia['historia_enfermedad_actual'])) . '</p>';
}

if (!empty($historia['antecedentes_personales'])) {
    $html .= '<h2>ANTECEDENTES PERSONALES</h2>
    <p>' . nl2br(htmlspecialchars($historia['antecedentes_personales'])) . '</p>';
}

if (!empty($historia['antecedentes_familiares'])) {
    $html .= '<h2>ANTECEDENTES FAMILIARES</h2>
    <p>' . nl2br(htmlspecialchars($historia['antecedentes_familiares'])) . '</p>';
}

if (!empty($historia['estado_mental'])) {
    $html .= '<h2>EVALUACIÓN DEL ESTADO MENTAL</h2>
    <p>' . nl2br(htmlspecialchars($historia['estado_mental'])) . '</p>';
}

// Agregar secciones adicionales si existen datos
if (!empty($historia['evaluacion_cognitiva'])) {
    $html .= '<h2>EVALUACIÓN COGNITIVA</h2>
    <p>' . nl2br(htmlspecialchars($historia['evaluacion_cognitiva'])) . '</p>';
}

if (!empty($historia['evaluacion_afectiva'])) {
    $html .= '<h2>EVALUACIÓN AFECTIVA</h2>
    <p>' . nl2br(htmlspecialchars($historia['evaluacion_afectiva'])) . '</p>';
}

if (!empty($historia['evaluacion_conductual'])) {
    $html .= '<h2>EVALUACIÓN CONDUCTUAL</h2>
    <p>' . nl2br(htmlspecialchars($historia['evaluacion_conductual'])) . '</p>';
}

if (!empty($historia['impresion_diagnostica'])) {
    $html .= '<h2>IMPRESIÓN DIAGNÓSTICA</h2>
    <p>' . nl2br(htmlspecialchars($historia['impresion_diagnostica'])) . '</p>';
}

if (!empty($historia['diagnostico_principal'])) {
    $html .= '<h2>DIAGNÓSTICO PRINCIPAL</h2>
    <p>' . htmlspecialchars($historia['diagnostico_principal']) . '</p>';
}

if (!empty($historia['diagnosticos_secundarios'])) {
    $html .= '<h2>DIAGNÓSTICOS SECUNDARIOS</h2>
    <p>' . nl2br(htmlspecialchars($historia['diagnosticos_secundarios'])) . '</p>';
}

if (!empty($historia['objetivos_terapeuticos'])) {
    $html .= '<h2>OBJETIVOS TERAPÉUTICOS</h2>
    <p>' . nl2br(htmlspecialchars($historia['objetivos_terapeuticos'])) . '</p>';
}

if (!empty($historia['intervencion_realizada'])) {
    $html .= '<h2>INTERVENCIÓN REALIZADA</h2>
    <p>' . nl2br(htmlspecialchars($historia['intervencion_realizada'])) . '</p>';
}

if (!empty($historia['recomendaciones'])) {
    $html .= '<h2>RECOMENDACIONES</h2>
    <p>' . nl2br(htmlspecialchars($historia['recomendaciones'])) . '</p>';
}

if (!empty($historia['proxima_cita'])) {
    $html .= '<h2>PRÓXIMA CITA</h2>
    <p>' . htmlspecialchars($historia['proxima_cita']) . '</p>';
}

$html .= '
<br><br>
<table border="0" cellpadding="4">
    <tr>
        <td style="text-align:center; border-top:1px solid #000;">
            <strong>' . htmlspecialchars($historia['prof_nombres'] . ' ' . $historia['prof_apellidos']) . '</strong><br>
            ' . htmlspecialchars($historia['especialidad']) . '<br>
            Licencia: ' . htmlspecialchars($historia['num_licencia']) . '
        </td>
    </tr>
</table>
';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('historia_clinica_' . $historia['nombres'] . '_' . $historia['fecha_consulta'] . '.pdf', 'D');
?>