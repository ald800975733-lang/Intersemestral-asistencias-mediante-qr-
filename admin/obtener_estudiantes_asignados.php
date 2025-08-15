<?php
session_start();
include '../includes/conexion.php'; // Ajusta ruta según estructura

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$id_docente = $data['id_docente'] ?? null;
$id_asignatura = $data['id_asignatura'] ?? null;
$id_grupo = $data['id_grupo'] ?? null;
$id_semestre = $data['id_semestre'] ?? null;

if (!$id_docente || !$id_asignatura || !$id_grupo || !$id_semestre) {
    echo json_encode([]);
    exit;
}

// Consulta para obtener estudiantes asignados a esta combinación docente, asignatura, grupo y semestre
$sql = "SELECT u.nombre 
        FROM estudiantes e
        JOIN usuarios u ON e.id_usuario = u.id_usuario
        JOIN asignaciones_estudiante ae ON e.id_estudiante = ae.estudiante_id
        JOIN asignaciones_docente ad ON ad.id_asignatura = ae.asignatura_id 
            AND ad.id_grupo = ae.grupo_id 
            AND ad.id_semestre = ae.semestre_id
        WHERE ad.id_docente = :id_docente
          AND ae.asignatura_id = :id_asignatura
          AND ae.grupo_id = :id_grupo
          AND ae.semestre_id = :id_semestre";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':id_docente' => $id_docente,
    ':id_asignatura' => $id_asignatura,
    ':id_grupo' => $id_grupo,
    ':id_semestre' => $id_semestre,
]);

$estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($estudiantes);
