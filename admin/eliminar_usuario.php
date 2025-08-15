<?php
session_start();
include '../includes/conexion.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = intval($_POST['id_usuario'] ?? 0);
    $rol = $_POST['rol'] ?? '';

    if ($id_usuario <= 0 || !in_array($rol, ['estudiante', 'docente'])) {
        die('Datos inválidos.');
    }

    try {
        $pdo->beginTransaction();

        if ($rol === 'estudiante') {
            // Obtener id_estudiante para borrar asistencias
            $stmt = $pdo->prepare("SELECT id_estudiante FROM estudiantes WHERE id_usuario = ?");
            $stmt->execute([$id_usuario]);
            $estudiante = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$estudiante) {
                throw new Exception("No se encontró estudiante para ese usuario.");
            }

            $id_estudiante = $estudiante['id_estudiante'];

            // Eliminar asistencias
            $stmt = $pdo->prepare("DELETE FROM asistencias WHERE estudiante_id = ?");
            $stmt->execute([$id_estudiante]);

            // Eliminar estudiante
            $stmt = $pdo->prepare("DELETE FROM estudiantes WHERE id_estudiante = ?");
            $stmt->execute([$id_estudiante]);

        } elseif ($rol === 'docente') {
            // Eliminar asignaciones de docente
            $stmt = $pdo->prepare("DELETE FROM asignaciones_docente WHERE docente_id = (SELECT id_docente FROM docentes WHERE id_usuario = ?)");
            $stmt->execute([$id_usuario]);

            // Eliminar docente
            $stmt = $pdo->prepare("DELETE FROM docentes WHERE id_usuario = ?");
            $stmt->execute([$id_usuario]);
        }

        // Finalmente eliminar usuario
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);

        $pdo->commit();

        header('Location: index.php?msg=usuario_eliminado');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error al eliminar usuario: " . $e->getMessage());
    }

} else {
    header('Location: index.php');
    exit;
}
