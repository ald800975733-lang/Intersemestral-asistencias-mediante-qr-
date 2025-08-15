<?php
session_start();
include '../includes/conexion.php';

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

// Verificar que el estudiante tenga esa asignación (para seguridad)
$stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM asignaciones_estudiante WHERE id_asignacion = ? AND estudiante_id = ?");
$stmtCheck->execute([$id_asignacion, $id_estudiante]);
if ($stmtCheck->fetchColumn() == 0) {
    die("No tienes acceso a esta asignación.");
}

// Obtener información de materia y grupo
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

// Extraer ids para consulta
$asignatura_id = $info['asignatura_id'];
$grupo_id = $info['grupo_id'];
$semestre_id = $info['semestre_id'];

// Obtener historial de asistencias del estudiante para esta asignación considerando asignaciones estudiante y docente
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
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Historial de Asistencia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="p-4">
    <h2>Historial de Asistencias</h2>
    <p><strong>Materia:</strong> <?= htmlspecialchars($info['materia']) ?>
       <strong>Grupo:</strong> <?= htmlspecialchars($info['grupo']) ?></p>

    <a href="perfil_estudiante.php" class="btn btn-secondary mb-3">🔙 Volver</a>

    <?php if (count($asistencias) > 0): ?>
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($asistencias as $asis): ?>
                    <tr>
                        <td><?= htmlspecialchars($asis['fecha']) ?></td>
                        <td><?= htmlspecialchars($asis['hora']) ?></td>
                        <td><?= htmlspecialchars($asis['estado']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No hay registros de asistencia para esta asignación.</p>
    <?php endif; ?>
</body>
</html>
