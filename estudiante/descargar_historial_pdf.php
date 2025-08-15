<?php
session_start();
include '../includes/conexion.php';

// Incluir FPDF
require_once '../fpdf/fpdf.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'estudiante') {
    header('Location: ../index.php');
    exit;
}

$id_usuario = $_SESSION['id_usuario'] ?? null;
if (!$id_usuario) {
    header('Location: ../index.php');
    exit;
}

$id_asignacion = isset($_GET['id_asignacion']) ? intval($_GET['id_asignacion']) : 0;
if ($id_asignacion <= 0) {
    die("Asignación no válida.");
}

// Obtener id_estudiante del usuario
$stmtEst = $pdo->prepare("SELECT id_estudiante FROM estudiantes WHERE id_usuario = ?");
$stmtEst->execute([$id_usuario]);
$estudiante = $stmtEst->fetch(PDO::FETCH_ASSOC);

if (!$estudiante) {
    die("Estudiante no encontrado.");
}
$id_estudiante = $estudiante['id_estudiante'];

// Verificar que el estudiante tenga esa asignación (seguridad)
$stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM asignaciones_estudiante WHERE id_asignacion = ? AND estudiante_id = ?");
$stmtCheck->execute([$id_asignacion, $id_estudiante]);
if ($stmtCheck->fetchColumn() == 0) {
    die("No tienes acceso a esta asignación.");
}

// Obtener información de materia y grupo y datos para filtrar asistencias
$stmtInfo = $pdo->prepare("
    SELECT a.nombre AS materia, g.nombre AS grupo, ae.asignatura_id, ae.grupo_id, ae.semestre_id
    FROM asignaciones_estudiante ae
    JOIN asignaturas a ON ae.asignatura_id = a.id_asignatura
    JOIN grupos g ON ae.grupo_id = g.id_grupo
    WHERE ae.id_asignacion = ?
");
$stmtInfo->execute([$id_asignacion]);
$info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

if (!$info) {
    die("Información de asignación no encontrada.");
}

$asignatura_id = $info['asignatura_id'];
$grupo_id = $info['grupo_id'];
$semestre_id = $info['semestre_id'];

// Obtener asistencias
$stmt = $pdo->prepare("
    SELECT fecha, hora, estado
    FROM asistencias
    WHERE estudiante_id = ?
      AND asignacion_id IN (
          SELECT id_asignacion FROM asignaciones_estudiante
          WHERE estudiante_id = ? AND asignatura_id = ? AND grupo_id = ? AND semestre_id = ?
          UNION
          SELECT id_asignacion FROM asignaciones_docente
          WHERE asignatura_id = ? AND grupo_id = ? AND semestre_id = ?
      )
    ORDER BY fecha DESC, hora DESC
");
$stmt->execute([
    $id_estudiante,
    $id_estudiante, $asignatura_id, $grupo_id, $semestre_id,
    $asignatura_id, $grupo_id, $semestre_id
]);
$asistencias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Crear PDF
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Historial de Asistencias',0,1,'C');
$pdf->Ln(5);

$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8, "Materia: " . $info['materia'], 0,1);
$pdf->Cell(0,8, "Grupo: " . $info['grupo'], 0,1);
$pdf->Ln(10);

if (count($asistencias) > 0) {
    // Encabezado tabla
    $pdf->SetFont('Arial','B',12);
    $pdf->Cell(50,10,'Fecha',1);
    $pdf->Cell(40,10,'Hora',1);
    $pdf->Cell(60,10,'Estado',1);
    $pdf->Ln();

    // Datos
    $pdf->SetFont('Arial','',12);
    foreach ($asistencias as $asis) {
        $pdf->Cell(50,10,$asis['fecha'],1);
        $pdf->Cell(40,10,$asis['hora'],1);
        $pdf->Cell(60,10,$asis['estado'],1);
        $pdf->Ln();
    }
} else {
    $pdf->Cell(0,10,'No hay registros de asistencia para esta asignacion.',0,1);
}

// Salida al navegador para descarga
$pdf->Output('D', 'Historial_Asistencia_'.$info['materia'].'_'.$info['grupo'].'.pdf');
exit;
