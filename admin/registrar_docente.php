<?php
session_start();
include '../includes/conexion.php';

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

    // Validaciones
    if (!$nombre) $errors[] = "El nombre es obligatorio.";
    if (!$correo || !filter_var($correo, FILTER_VALIDATE_EMAIL)) $errors[] = "Correo inválido.";
    if (!$password || strlen($password) < 6) $errors[] = "La contraseña debe tener al menos 6 caracteres.";

    // Verificar correo único
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    if ($stmt->rowCount() > 0) $errors[] = "El correo ya está registrado.";

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $rol = 'docente';

        // Insertar usuario
        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, correo, contraseña, rol) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nombre, $correo, $hash, $rol]);
        $id_usuario = $pdo->lastInsertId();

        // Insertar en tabla docentes solo con id_usuario
        $stmt = $pdo->prepare("INSERT INTO docentes (id_usuario) VALUES (?)");
        $stmt->execute([$id_usuario]);

        $success = true;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Registrar Nuevo Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2>Registrar Nuevo Docente</h2>

    <div class="mb-4">
        <a href="index.php" class="btn btn-secondary">← Volver al Panel</a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            Docente registrado exitosamente. <a href="index.php">Volver al panel</a>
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

        <form method="POST" action="registrar_docente.php" novalidate>
            <div class="mb-3">
                <label for="nombre" class="form-label">Nombre Completo</label>
                <input type="text" class="form-control" id="nombre" name="nombre" required
                       value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label for="correo" class="form-label">Correo Electrónico</label>
                <input type="email" class="form-control" id="correo" name="correo" required
                       value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" class="form-control" id="password" name="password" required minlength="6">
            </div>

            <button type="submit" class="btn btn-primary">Registrar Docente</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
