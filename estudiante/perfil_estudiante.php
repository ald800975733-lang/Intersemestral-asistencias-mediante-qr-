<?php
session_start();

$conexion_ruta = __DIR__ . '/../includes/conexion.php';
if (!file_exists($conexion_ruta)) {
    die("Error: No se pudo cargar el archivo de conexión.");
}
include $conexion_ruta;

if (!isset($pdo)) {
    die("Error: La conexión a la base de datos no está disponible.");
}

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'estudiante') {
    header('Location: ../index.php');
    exit;
}

$id_usuario = $_SESSION['id_usuario'];

// Importar librería PHP QR Code
require_once __DIR__ . '/../phpqrcode/qrlib.php';

// Obtener datos básicos del estudiante
$stmt = $pdo->prepare("SELECT u.nombre, e.matricula, e.id_estudiante FROM usuarios u
                       INNER JOIN estudiantes e ON u.id_usuario = e.id_usuario
                       WHERE u.id_usuario = ?");
$stmt->execute([$id_usuario]);
$datos = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$datos) {
    die("Estudiante no encontrado.");
}

$id_estudiante = $datos['id_estudiante'];

// Obtener QR (nombre archivo) si existe
$stmtQR = $pdo->prepare("SELECT codigo_qr FROM codigos_qr WHERE estudiante_id = ?");
$stmtQR->execute([$id_estudiante]);
$qr = $stmtQR->fetchColumn();

// Generar QR automáticamente si no existe
if (!$qr) {
    $nombre = $datos['nombre'] ?? 'SinNombre';
    $matricula = $datos['matricula'] ?? 'SinMatricula';
    $contenidoQR = "Nombre: $nombre\nMatrícula: $matricula";

    // Nombre del archivo QR (por ejemplo matrícula.png)
    $nombreArchivo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $matricula) . ".png";
    $rutaQR = __DIR__ . '/../qr_codes/' . $nombreArchivo;

    // Generar QR y guardar archivo
    QRcode::png($contenidoQR, $rutaQR, QR_ECLEVEL_H, 6);

    // Guardar registro en la BD
    $stmtInsert = $pdo->prepare("INSERT INTO codigos_qr (estudiante_id, codigo_qr) VALUES (?, ?)");
    $stmtInsert->execute([$id_estudiante, $nombreArchivo]);

    // Actualizar variable para mostrarlo
    $qr = $nombreArchivo;
}

// Obtener asignaciones del estudiante con id_asignacion
$stmtAsignaciones = $pdo->prepare("
    SELECT ae.id_asignacion, ae.grupo_id, g.nombre AS nombre_grupo,
           ae.asignatura_id, a.nombre AS nombre_asignatura
    FROM asignaciones_estudiante ae
    INNER JOIN grupos g ON ae.grupo_id = g.id_grupo
    INNER JOIN asignaturas a ON ae.asignatura_id = a.id_asignatura
    WHERE ae.estudiante_id = ?
    ORDER BY g.nombre, a.nombre
");
$stmtAsignaciones->execute([$id_estudiante]);
$asignaciones = $stmtAsignaciones->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Perfil Estudiante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
<div class="container mt-4 mb-5">
    <div class="card shadow p-4 rounded-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="text-primary">🎓 Bienvenid@, <?= htmlspecialchars($datos['nombre'] ?? 'Estudiante') ?></h3>
            <a href="../logout.php" class="btn btn-danger">Cerrar sesión</a>
        </div>

        <div class="row">
            <!-- Datos personales y QR -->
            <div class="col-md-4 text-center">
                <h5 class="text-success">🎯 Tu Código QR</h5>
                <?php if ($qr && file_exists(__DIR__ . '/../qr_codes/' . $qr)): ?>
                    <img src="../qr_codes/<?= htmlspecialchars($qr) ?>" alt="Código QR" class="img-thumbnail rounded shadow-sm mb-2" style="max-width: 250px;">
                    <p><strong>Matrícula:</strong> <?= htmlspecialchars($datos['matricula'] ?? '') ?></p>
                    <p><strong>Nombre:</strong> <?= htmlspecialchars($datos['nombre'] ?? '') ?></p>
                    <a href="../qr_codes/<?= htmlspecialchars($qr) ?>" download="QR_<?= htmlspecialchars($datos['matricula']) ?>_<?= preg_replace('/\s+/', '_', $datos['nombre']) ?>.png" class="btn btn-outline-primary btn-sm mb-3">⬇️ Descargar QR</a>
                <?php else: ?>
                    <p class="text-danger">No se encontró código QR. Contacta a soporte.</p>
                <?php endif; ?>
            </div>

            <!-- Asignaciones con botones historial y pdf -->
            <div class="col-md-8">
                <h5 class="text-info">📚 Tus asignaturas y grupos</h5>
                <?php if (count($asignaciones) > 0): ?>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Grupo</th>
                            <th>Asignatura</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($asignaciones as $a): ?>
                        <tr>
                            <td><?= htmlspecialchars($a['nombre_grupo']) ?></td>
                            <td><?= htmlspecialchars($a['nombre_asignatura']) ?></td>
                            <td>
                                <a href="historial_estudiante.php?id_asignacion=<?= $a['id_asignacion'] ?>" class="btn btn-secondary btn-sm">📜 Ver historial</a>
                                <a href="descargar_historial_pdf.php?id_asignacion=<?= $a['id_asignacion'] ?>" class="btn btn-outline-success btn-sm ms-2">⬇️ Descargar PDF</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p>No tienes asignaturas ni grupos asignados.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
