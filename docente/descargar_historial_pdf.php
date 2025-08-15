<?php
session_start();
include '../includes/conexion.php';
require_once('../fpdf/fpdf.php'); // Asegúrate que la ruta sea correcta

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'docente') {
    header('Location: ../index.php');
    exit;
}

$id_asignacion = isset($_GET['id_asignacion']) ? intval($_GET['id_asignacion']) : 0;
if ($id_asignacion <= 0) {
    die("Asignación no válida.");
}

// Obtener info de materia y grupo
$stmtInfo = $pdo->prepare("
    SELECT a.nombre AS materia, g.nombre AS grupo
    FROM asignaciones_docente ad
    JOIN asignaturas a ON ad.asignatura_id = a.id_asignatura
    JOIN grupos g ON ad.grupo_id = g.id_grupo
    WHERE ad.id_asignacion = ?
");
$stmtInfo->execute([$id_asignacion]);
$info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

if (!$info) {
    die("No se encontró información de la asignación.");
}

// Obtener todos los estudiantes inscritos y sus asistencias (si las hay)
$stmtDatos = $pdo->prepare("
    SELECT e.matricula, u.nombre AS estudiante,
           asis.fecha, asis.hora, asis.estado
    FROM asignaciones_estudiante ae
    JOIN estudiantes e ON ae.estudiante_id = e.id_estudiante
    JOIN usuarios u ON e.id_usuario = u.id_usuario
    LEFT JOIN asistencias asis 
        ON asis.estudiante_id = e.id_estudiante
        AND asis.asignacion_id = ?
    WHERE ae.asignatura_id = (
        SELECT asignatura_id FROM asignaciones_docente WHERE id_asignacion = ?
    )
    AND ae.grupo_id = (
        SELECT grupo_id FROM asignaciones_docente WHERE id_asignacion = ?
    )
    AND ae.semestre_id = (
        SELECT semestre_id FROM asignaciones_docente WHERE id_asignacion = ?
    )
    ORDER BY u.nombre
");
$stmtDatos->execute([$id_asignacion, $id_asignacion, $id_asignacion, $id_asignacion]);
$datos = $stmtDatos->fetchAll(PDO::FETCH_ASSOC);

// Crear PDF
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'Historial de Asistencias', 0, 1, 'C');
$pdf->Ln(5);
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(0, 8, 'Materia: ' . $info['materia'], 0, 1);
$pdf->Cell(0, 8, 'Grupo: ' . $info['grupo'], 0, 1);
$pdf->Ln(5);

// Encabezados
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 8, 'Matricula', 1);
$pdf->Cell(60, 8, 'Estudiante', 1);
$pdf->Cell(25, 8, 'Fecha', 1);
$pdf->Cell(20, 8, 'Hora', 1);
$pdf->Cell(35, 8, 'Estado', 1);
$pdf->Ln();

// Datos
$pdf->SetFont('Arial', '', 10);
foreach ($datos as $a) {
    $fecha = $a['fecha'] ?? 'Sin registro';
    $hora = $a['hora'] ?? '-';
    $estado = $a['estado'] ?? 'No asistió';

    $pdf->Cell(30, 8, $a['matricula'], 1);
    $pdf->Cell(60, 8, utf8_decode($a['estudiante']), 1);
    $pdf->Cell(25, 8, $fecha, 1);
    $pdf->Cell(20, 8, $hora, 1);
    $pdf->Cell(35, 8, $estado, 1);
    $pdf->Ln();
}

$pdf->Output('D', 'historial_asistencias.pdf');
exit;
?>
