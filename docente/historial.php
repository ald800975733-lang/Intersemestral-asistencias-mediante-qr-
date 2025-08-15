<?php
session_start();
include '../includes/conexion.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'docente') {
    header('Location: ../index.php');
    exit;
}

$id_asignacion = isset($_GET['id_asignacion']) ? intval($_GET['id_asignacion']) : 0;
if ($id_asignacion <= 0) {
    die("Asignación no válida.");
}

// Obtener info de la asignación para mostrar materia y grupo
$stmtInfo = $pdo->prepare("
    SELECT ad.asignatura_id, ad.grupo_id, ad.semestre_id,
           a.nombre AS materia, g.nombre AS grupo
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

$asignatura_id = $info['asignatura_id'];
$grupo_id = $info['grupo_id'];
$semestre_id = $info['semestre_id'];

// Obtener todos los estudiantes inscritos en esa asignación (materia, grupo, semestre)
$stmtEstudiantes = $pdo->prepare("
    SELECT e.id_estudiante, e.matricula, u.nombre AS estudiante
    FROM asignaciones_estudiante ae
    JOIN estudiantes e ON ae.estudiante_id = e.id_estudiante
    JOIN usuarios u ON e.id_usuario = u.id_usuario
    WHERE ae.asignatura_id = ? AND ae.grupo_id = ? AND ae.semestre_id = ?
    ORDER BY u.nombre
");
$stmtEstudiantes->execute([$asignatura_id, $grupo_id, $semestre_id]);
$estudiantes = $stmtEstudiantes->fetchAll(PDO::FETCH_ASSOC);

// Obtener asistencias para esta asignación, para todos los estudiantes
$stmtAsistencias = $pdo->prepare("
    SELECT estudiante_id, fecha, hora, estado
    FROM asistencias
    WHERE asignacion_id = ? 
");
$stmtAsistencias->execute([$id_asignacion]);
$asistenciasRaw = $stmtAsistencias->fetchAll(PDO::FETCH_ASSOC);

// Organizar asistencias por estudiante_id y fecha para fácil búsqueda
$asistencias = [];
foreach ($asistenciasRaw as $asi) {
    // Por simplicidad, solo guardamos la última asistencia (fecha y hora) por estudiante
    // Si quieres mostrar varias asistencias por estudiante, deberías cambiar esta lógica.
    if (!isset($asistencias[$asi['estudiante_id']]) ||
        $asi['fecha'] > $asistencias[$asi['estudiante_id']]['fecha'] ||
        ($asi['fecha'] == $asistencias[$asi['estudiante_id']]['fecha'] && $asi['hora'] > $asistencias[$asi['estudiante_id']]['hora'])
    ) {
        $asistencias[$asi['estudiante_id']] = [
            'fecha' => $asi['fecha'],
            'hora' => $asi['hora'],
            'estado' => $asi['estado'],
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Asistencias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <h2>Historial de Asistencias</h2>
    <p><strong>Materia:</strong> <?= htmlspecialchars($info['materia']) ?>  
       <strong>Grupo:</strong> <?= htmlspecialchars($info['grupo']) ?></p>

    <a href="perfil_docente.php" class="btn btn-secondary mb-3">🔙 Volver</a>

    <?php if (count($estudiantes) > 0): ?>
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Matrícula</th>
                    <th>Estudiante</th>
                    <th>Última Fecha</th>
                    <th>Hora</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($estudiantes as $est): 
                    $asi = $asistencias[$est['id_estudiante']] ?? null;
                    $fecha = $asi['fecha'] ?? 'Sin registro';
                    $hora = $asi['hora'] ?? '-';
                    $estado = $asi['estado'] ?? 'No asistió';
                ?>
                    <tr>
                        <td><?= htmlspecialchars($est['matricula']) ?></td>
                        <td><?= htmlspecialchars($est['estudiante']) ?></td>
                        <td><?= htmlspecialchars($fecha) ?></td>
                        <td><?= htmlspecialchars($hora) ?></td>
                        <td><?= htmlspecialchars($estado) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No hay estudiantes inscritos en esta asignación.</p>
    <?php endif; ?>
</body>
</html>
