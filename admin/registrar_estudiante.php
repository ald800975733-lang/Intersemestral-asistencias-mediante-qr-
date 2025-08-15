<?php
session_start();
include '../includes/conexion.php';
require_once '../phpqrcode/qrlib.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $matricula = trim($_POST['matricula'] ?? '');

    // Validaciones
    if (!$nombre) $errors[] = "El nombre es obligatorio.";
    if (!$correo || !filter_var($correo, FILTER_VALIDATE_EMAIL)) $errors[] = "Correo inválido.";
    if (!$password || strlen($password) < 6) $errors[] = "La contraseña debe tener al menos 6 caracteres.";
    if (!$matricula) $errors[] = "La matrícula es obligatoria.";

    // Verificar unicidad
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    if ($stmt->rowCount() > 0) $errors[] = "El correo ya está registrado.";

    $stmt = $pdo->prepare("SELECT * FROM estudiantes WHERE matricula = ?");
    $stmt->execute([$matricula]);
    if ($stmt->rowCount() > 0) $errors[] = "La matrícula ya está registrada.";

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $rol = 'estudiante';

        // Insertar usuario
        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, correo, contraseña, rol) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nombre, $correo, $hash, $rol]);

        $id_usuario = $pdo->lastInsertId();

        // Generar código QR
        $data_qr = "ID:$id_usuario|MATRICULA:$matricula";
        $dir_qr = '../qr_codes/';
        if (!file_exists($dir_qr)) mkdir($dir_qr, 0755, true);
        $filename = "qr_{$id_usuario}_" . time() . ".png";
        $filepath = $dir_qr . $filename;
        QRcode::png($data_qr, $filepath, QR_ECLEVEL_L, 4);

        // Insertar estudiante (sin grupo ni semestre)
        $stmt = $pdo->prepare("INSERT INTO estudiantes (id_usuario, matricula, codigo_qr) VALUES (?, ?, ?)");
        $stmt->execute([$id_usuario, $matricula, $filename]);

        $success = true;
    }
}
?>

<!-- HTML para formulario -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Registrar Nuevo Estudiante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2>Registrar Nuevo Estudiante</h2>

    <?php if ($success): ?>
        <div class="alert alert-success">
            Estudiante registrado exitosamente. <a href="index.php">Volver al panel</a>
        </div>
    <?php else: ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="registrar_estudiante.php" novalidate>
            <div class="mb-3">
                <label for="nombre" class="form-label">Nombre Completo</label>
                <input type="text" class="form-control" id="nombre" name="nombre" required value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label for="correo" class="form-label">Correo Electrónico</label>
                <input type="email" class="form-control" id="correo" name="correo" required value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" class="form-control" id="password" name="password" required minlength="6">
            </div>
            <div class="mb-3">
                <label for="matricula" class="form-label">Matrícula</label>
                <input type="text" class="form-control" id="matricula" name="matricula" required value="<?= htmlspecialchars($_POST['matricula'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-primary">Registrar Estudiante</button>
            <a href="index.php" class="btn btn-secondary ms-2">Cancelar</a>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
