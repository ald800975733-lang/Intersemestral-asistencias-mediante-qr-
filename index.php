<?php 
session_start();
include 'includes/conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = $_POST['correo'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($contrasena, $usuario['contraseña'])) {
        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['rol'] = $usuario['rol'];

        switch ($usuario['rol']) {
            case 'admin':
                header('Location: admin/index.php');
                break;
            case 'docente':
                header('Location: docente/perfil_docente.php');
                break;
            case 'estudiante':
                header('Location: estudiante/perfil_estudiante.php');
                break;
            default:
                session_destroy();
                die("Rol de usuario no válido.");
        }
        exit;
    } else {
        $error = "❌ Correo o contraseña incorrectos.";
    }
}

if (isset($_GET['registro']) && $_GET['registro'] === 'exito') {
    $mensaje_exito = "¡Registro exitoso! Ahora puedes iniciar sesión.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Inicio de Sesión - Asistencia QR</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
  <div class="container mt-5">
    <?php if (isset($mensaje_exito)): ?>
      <div class="alert alert-success text-center"><?= htmlspecialchars($mensaje_exito) ?></div>
    <?php endif; ?>

    <div class="row justify-content-center">
      <div class="col-md-4">
        <div class="card shadow-lg">
          <div class="card-body">
            <h3 class="text-center mb-4">Iniciar Sesión</h3>

            <?php if (isset($error)): ?>
              <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
              <div class="mb-3">
                <label class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" name="correo" required autofocus>
              </div>
              <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-control" name="contrasena" required>
              </div>
              <button type="submit" class="btn btn-primary w-100">Ingresar</button>
            </form>

            <p class="mt-4 text-center text-muted small">
              Si no tienes cuenta, comunícate con el administrador de tu institución <strong>UMB</strong> para solicitar acceso.
            </p>

          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
