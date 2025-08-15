<?php
session_start();
include '../includes/conexion.php';

// Cabecera para respuesta JSON
header('Content-Type: application/json');

// Validar sesión admin
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$id_usuario_estudiante = $_POST['id_usuario'] ?? null;
$id_asignatura = $_POST['id_asignatura'] ?? null;
$id_grupo = $_POST['id_grupo'] ?? null;
$id_semestre = $_POST['id_semestre'] ?? null;

if (!$id_usuario_estudiante || !$id_asignatura || !$id_grupo || !$id_semestre) {
    echo json_encode(['success' => false, 'message' => 'Por favor complete todos los campos']);
    exit;
}

// Obtener id_estudiante de la tabla estudiantes según id_usuario
$stmt = $pdo->prepare("SELECT id_estudiante FROM estudiantes WHERE id_usuario = ?");
$stmt->execute([$id_usuario_estudiante]);
$estudiante = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$estudiante) {
    echo json_encode(['success' => false, 'message' => 'Estudiante no encontrado']);
    exit;
}

$id_estudiante = $estudiante['id_estudiante'];

// Verificar duplicados
$check = $pdo->prepare("SELECT * FROM asignaciones_estudiante WHERE estudiante_id = ? AND asignatura_id = ? AND grupo_id = ? AND semestre_id = ?");
$check->execute([$id_estudiante, $id_asignatura, $id_grupo, $id_semestre]);

if ($check->rowCount() > 0) {
    echo json_encode(['success' => false, 'message' => 'Esta asignación ya existe para este estudiante']);
    exit;
}

// Insertar asignación
$stmt_insert = $pdo->prepare("INSERT INTO asignaciones_estudiante (estudiante_id, asignatura_id, grupo_id, semestre_id) VALUES (?, ?, ?, ?)");

if ($stmt_insert->execute([$id_estudiante, $id_asignatura, $id_grupo, $id_semestre])) {
    echo json_encode(['success' => true, 'message' => 'Asignación exitosa']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al asignar']);
}
