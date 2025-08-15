<?php
session_start();
include 'includes/conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';
    $rol = $_POST['rol'] ?? '';

    $errores = [];

    if (empty($nombre)) {
        $errores[] = "El nombre es obligatorio.";
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El correo no es válido.";
    }
    if (strlen($contrasena) < 6) {
        $errores[] = "La contraseña debe tener al menos 6 caracteres.";
    }
    if ($contrasena !== $confirmar) {
        $errores[] = "Las contraseñas no coinciden.";
    }
    if (!in_array($rol, ['admin', 'docente', 'estudiante'])) {
        $errores[] = "Selecciona un rol válido.";
    }

    if (empty($errores)) {
        $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
        $stmt->execute([$correo]);

        if ($stmt->fetch()) {
            $errores[] = "El correo ya está registrado.";
        } else {
            $hash = password_hash($contrasena, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, correo, contraseña, rol) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $correo, $hash, $rol]);
            header("Location: index.php?registro=exito");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Registro - Asistencia QR</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
  <div class="container mt-5">
    <div class="row justify-content-center">
      <div class="col-md-5">
        <div class="card shadow-lg">
          <div class="card-body">
            <h3 class="text-center mb-4">Crear Cuenta</h3>

            <?php if (!empty($errores)): ?>
              <div class="alert alert-danger">
                <ul class="mb-0">
                  <?php foreach ($errores as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <form method="POST" novalidate>
              <div class="mb-3">
                <label class="form-label">Nombre completo</label>
                <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($nombre ?? '') ?>" required autofocus>
              </div>
              <div class="mb-3">
                <label class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" name="correo" value="<?= htmlspecialchars($correo ?? '') ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-control" name="contrasena" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Confirmar contraseña</label>
                <input type="password" class="form-control" name="confirmar" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Rol</label>
                <select name="rol" class="form-select" required>
                  <option value="" disabled <?= empty($rol) ? 'selected' : '' ?>>Selecciona un rol</option>
                  <option value="admin" <?= (isset($rol) && $rol === 'admin') ? 'selected' : '' ?>>Administrador</option>
                  <option value="docente" <?= (isset($rol) && $rol === 'docente') ? 'selected' : '' ?>>Docente</option>
                  <option value="estudiante" <?= (isset($rol) && $rol === 'estudiante') ? 'selected' : '' ?>>Estudiante</option>
                </select>
              </div>
              <button type="submit" class="btn btn-primary w-100">Registrarse</button>
            </form>

            <div class="mt-3 text-center">
              <a href="index.php">¿Ya tienes cuenta? Inicia sesión aquí</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
