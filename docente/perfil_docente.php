<?php
session_start();
include '../includes/conexion.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'docente') {
    header('Location: ../index.php');
    exit;
}

$id_usuario = $_SESSION['id_usuario'] ?? null;
if (!$id_usuario) {
    header('Location: ../index.php');
    exit;
}

// Obtener nombre del docente desde usuarios
$stmtDocente = $pdo->prepare("
    SELECT u.nombre 
    FROM docentes d
    INNER JOIN usuarios u ON d.id_usuario = u.id_usuario
    WHERE d.id_usuario = ?
");
$stmtDocente->execute([$id_usuario]);
$docente = $stmtDocente->fetch(PDO::FETCH_ASSOC);

$nombre_docente = $docente ? $docente['nombre'] : 'Docente';

// Obtener asignaciones (materia + grupo)
$sql = "
    SELECT ad.id_asignacion, g.nombre AS nombre_grupo, a.nombre AS nombre_materia
    FROM asignaciones_docente ad
    JOIN grupos g ON ad.grupo_id = g.id_grupo
    JOIN asignaturas a ON ad.asignatura_id = a.id_asignatura
    WHERE ad.docente_id = (SELECT id_docente FROM docentes WHERE id_usuario = ?)
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id_usuario]);
$asignaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Panel del Docente</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body { background-color: #f8f9fa; }
    .header {
      background: linear-gradient(90deg, #0d6efd, #084298);
      color: white;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 20px;
    }
    .btn-lg { font-size: 1.2rem; }
  </style>
</head>
<body>
  <div class="container mt-4">
    <!-- Bienvenida -->
    <div class="header d-flex justify-content-between align-items-center">
      <div>
        <h2>Bienvenid@, <?= htmlspecialchars($nombre_docente) ?></h2>
        <p class="mb-0">Panel de control del docente</p>
      </div>
      <a href="../logout.php" class="btn btn-danger">Cerrar sesión</a>
    </div>

    <!-- Botón para ir al registro de asistencia -->
    <div class="mb-4">
      <a href="registrar_asistencia.php" class="btn btn-success btn-lg">
        📷 Registrar asistencia (Escanear QR)
      </a>
    </div>

    <!-- Listado de asignaciones -->
    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Grupos y materias asignados</h5>
      </div>
      <div class="card-body p-0">
        <?php if(count($asignaciones) > 0): ?>
          <table class="table mb-0 table-striped">
            <thead class="table-dark">
              <tr>
                <th>Grupo</th>
                <th>Materia</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($asignaciones as $a): ?>
              <tr>
                <td><?= htmlspecialchars($a['nombre_grupo']) ?></td>
                <td><?= htmlspecialchars($a['nombre_materia']) ?></td>
                <td>
                  <a href="historial.php?id_asignacion=<?= $a['id_asignacion'] ?>" class="btn btn-secondary btn-sm">📜 Ver historial</a>
                  <a href="descargar_historial_pdf.php?id_asignacion=<?= $a['id_asignacion'] ?>" class="btn btn-outline-success btn-sm ms-2">⬇️ Descargar PDF</a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="p-3">No tienes grupos ni materias asignados actualmente.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
