<?php
session_start();
include_once "conexion.php";

header('Content-Type: application/json');

if (!isset($_SESSION['id_profesional'])) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

$id_profesional = $_SESSION['id_profesional'];

// Obtener historia clínica por ID de cita
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id_cita'])) {
    $id_cita = $_GET['id_cita'];
    
    $stmt = $conexion->prepare("
        SELECT hc.*, p.nombres, p.apellidos 
        FROM historias_clinicas hc
        JOIN paciente p ON hc.id_paciente = p.id_usuario
        WHERE hc.id_cita = ? AND hc.id_profesional = ?
    ");
    $stmt->bind_param("ii", $id_cita, $id_profesional);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $historia = $result->fetch_assoc();
        echo json_encode(['status' => 'success', 'data' => $historia]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Historia clínica no encontrada']);
    }
    exit();
}

// Guardar o actualizar historia clínica
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['action']) || $input['action'] !== 'guardar_historia') {
        echo json_encode(['status' => 'error', 'message' => 'Acción no válida']);
        exit();
    }
    
    // Verificar que el profesional tenga acceso a esta cita
    $stmt = $conexion->prepare("
        SELECT id_cita FROM citas 
        WHERE id_cita = ? AND id_profesional = ?
    ");
    $stmt->bind_param("ii", $input['id_cita'], $id_profesional);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'No tienes permisos para esta cita']);
        exit();
    }
    
    // Verificar si ya existe una historia clínica para esta cita
    $stmt = $conexion->prepare("SELECT id_historia FROM historias_clinicas WHERE id_cita = ?");
    $stmt->bind_param("i", $input['id_cita']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Actualizar historia existente
        $stmt = $conexion->prepare("
            UPDATE historias_clinicas SET
                fecha_consulta = ?,
                motivo_consulta = ?,
                historia_enfermedad_actual = ?,
                antecedentes_personales = ?,
                antecedentes_familiares = ?,
                estado_mental = ?,
                evaluacion_cognitiva = ?,
                evaluacion_afectiva = ?,
                evaluacion_conductual = ?,
                impresion_diagnostica = ?,
                diagnostico_principal = ?,
                diagnosticos_secundarios = ?,
                objetivos_terapeuticos = ?,
                intervencion_realizada = ?,
                recomendaciones = ?,
                proxima_cita = ?
            WHERE id_cita = ?
        ");
        
        $stmt->bind_param(
            "ssssssssssssssssi",
            $input['fecha_consulta'],
            $input['motivo_consulta'],
            $input['historia_enfermedad_actual'],
            $input['antecedentes_personales'],
            $input['antecedentes_familiares'],
            $input['estado_mental'],
            $input['evaluacion_cognitiva'],
            $input['evaluacion_afectiva'],
            $input['evaluacion_conductual'],
            $input['impresion_diagnostica'],
            $input['diagnostico_principal'],
            $input['diagnosticos_secundarios'],
            $input['objetivos_terapeuticos'],
            $input['intervencion_realizada'],
            $input['recomendaciones'],
            $input['proxima_cita'],
            $input['id_cita']
        );
    } else {
        // Insertar nueva historia
        $stmt = $conexion->prepare("
            INSERT INTO historias_clinicas (
                id_cita, id_profesional, id_paciente, fecha_consulta, motivo_consulta,
                historia_enfermedad_actual, antecedentes_personales, antecedentes_familiares,
                estado_mental, evaluacion_cognitiva, evaluacion_afectiva, evaluacion_conductual,
                impresion_diagnostica, diagnostico_principal, diagnosticos_secundarios,
                objetivos_terapeuticos, intervencion_realizada, recomendaciones, proxima_cita
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "iiissssssssssssssss",
            $input['id_cita'],
            $id_profesional,
            $input['id_paciente'],
            $input['fecha_consulta'],
            $input['motivo_consulta'],
            $input['historia_enfermedad_actual'],
            $input['antecedentes_personales'],
            $input['antecedentes_familiares'],
            $input['estado_mental'],
            $input['evaluacion_cognitiva'],
            $input['evaluacion_afectiva'],
            $input['evaluacion_conductual'],
            $input['impresion_diagnostica'],
            $input['diagnostico_principal'],
            $input['diagnosticos_secundarios'],
            $input['objetivos_terapeuticos'],
            $input['intervencion_realizada'],
            $input['recomendaciones'],
            $input['proxima_cita']
        );
    }
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Historia clínica guardada correctamente']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al guardar la historia clínica: ' . $stmt->error]);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
?>