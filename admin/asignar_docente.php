<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

// Incluye tu conexión PDO
include '../includes/conexion.php'; // Debe definir $pdo

// Validar sesión admin
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Acceso no autorizado.']);
    exit;
}

// Validar campos POST
if (
    empty($_POST['id_docente']) ||    // este es id_usuario del docente
    empty($_POST['id_asignatura']) ||
    empty($_POST['id_grupo']) ||
    empty($_POST['id_semestre'])
) {
    echo json_encode(['status' => 'error', 'message' => 'Complete todos los campos.']);
    exit;
}

$id_usuario_docente = (int) $_POST['id_docente'];  // id_usuario enviado
$id_asignatura = (int) $_POST['id_asignatura'];
$id_grupo = (int) $_POST['id_grupo'];
$id_semestre = (int) $_POST['id_semestre'];

// Obtener id_docente real desde tabla docentes
$stmt = $pdo->prepare("SELECT id_docente FROM docentes WHERE id_usuario = ?");
$stmt->execute([$id_usuario_docente]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['status' => 'error', 'message' => 'Docente no encontrado.']);
    exit;
}

$id_docente = (int) $row['id_docente'];

// Verificar si ya existe asignación igual
$stmt = $pdo->prepare("SELECT 1 FROM asignaciones_docente WHERE docente_id = ? AND asignatura_id = ? AND grupo_id = ? AND semestre_id = ?");
$stmt->execute([$id_docente, $id_asignatura, $id_grupo, $id_semestre]);
if ($stmt->fetchColumn()) {
    echo json_encode(['status' => 'error', 'message' => 'La asignación ya existe.']);
    exit;
}

// Insertar asignación
$stmt = $pdo->prepare("INSERT INTO asignaciones_docente (docente_id, asignatura_id, grupo_id, semestre_id) VALUES (?, ?, ?, ?)");
if ($stmt->execute([$id_docente, $id_asignatura, $id_grupo, $id_semestre])) {
    echo json_encode(['status' => 'success', 'message' => 'Docente asignado correctamente.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error al asignar docente.']);
}
