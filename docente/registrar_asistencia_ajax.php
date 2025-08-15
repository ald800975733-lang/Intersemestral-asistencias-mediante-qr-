

<?php
session_start();
include '../includes/conexion.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
if (!$data || empty($data['codigo_qr']) || empty($data['asignacion_id'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
    exit;
}

$codigo_qr = trim($data['codigo_qr']);
$asignacion_id = intval($data['asignacion_id']);

// Extraer matrícula del código QR
$matricula = null;

// Reemplazar posibles retornos de carro y separar en líneas
$lineas = explode("\n", str_replace("\r", "\n", $codigo_qr));

foreach ($lineas as $linea) {
    $linea = trim($linea);
    if (stripos($linea, 'Matrícula:') !== false) {
        // Extraer lo que venga después de "Matrícula:"
        $partes = explode(':', $linea);
        if (isset($partes[1])) {
            $matricula = trim($partes[1]);
            // Remover extensión si existe
            $matricula = preg_replace('/\.png$/i', '', $matricula);
            break;
        }
    }
}

if (!$matricula) {
    // Si no se encontró matrícula, usar todo el código QR y limpiar
    $matricula = trim($codigo_qr);
    $matricula = preg_replace('/\.png$/i', '', $matricula);
}

// Log para depuración
file_put_contents('log_matricula.txt', date('Y-m-d H:i:s') . " | Matrícula antes de buscar en BD: '$matricula'" . PHP_EOL, FILE_APPEND);

// Buscar estudiante por matrícula (ignorar mayúsculas, espacios)
$stmt = $pdo->prepare("SELECT id_estudiante FROM estudiantes WHERE REPLACE(LOWER(matricula), ' ', '') = REPLACE(LOWER(?), ' ', '')");
$stmt->execute([$matricula]);
$estudiante = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$estudiante) {
    echo json_encode(['success' => false, 'message' => "Estudiante no encontrado con matrícula: $matricula"]);
    exit;
}

$id_estudiante = $estudiante['id_estudiante'];

// Obtener asignatura_id, grupo_id, semestre_id según el id_asignacion recibido
$stmtAsign = $pdo->prepare("SELECT asignatura_id, grupo_id, semestre_id FROM asignaciones_docente WHERE id_asignacion = ?");
$stmtAsign->execute([$asignacion_id]);
$datosAsignacion = $stmtAsign->fetch(PDO::FETCH_ASSOC);

if (!$datosAsignacion) {
    echo json_encode(['success' => false, 'message' => "Asignación inválida."]);
    exit;
}

$asignatura_id = $datosAsignacion['asignatura_id'];
$grupo_id = $datosAsignacion['grupo_id'];
$semestre_id = $datosAsignacion['semestre_id'];

// Debug: Log asignaciones del estudiante
$stmtAsignEst = $pdo->prepare("SELECT id_asignacion, asignatura_id, grupo_id, semestre_id FROM asignaciones_estudiante WHERE estudiante_id = ?");
$stmtAsignEst->execute([$id_estudiante]);
$asignacionesEstudiante = $stmtAsignEst->fetchAll(PDO::FETCH_ASSOC);

file_put_contents('log_matricula.txt', date('Y-m-d H:i:s') . " | Asignaciones del estudiante: " . json_encode($asignacionesEstudiante) . PHP_EOL, FILE_APPEND);
file_put_contents('log_matricula.txt', date('Y-m-d H:i:s') . " | id_asignacion recibido: $asignacion_id" . PHP_EOL, FILE_APPEND);

// Validar que el estudiante esté inscrito en asignaciones_estudiante según asignatura, grupo y semestre
$stmtCheck = $pdo->prepare("
    SELECT * FROM asignaciones_estudiante 
    WHERE estudiante_id = ? AND asignatura_id = ? AND grupo_id = ? AND semestre_id = ?
");
$stmtCheck->execute([$id_estudiante, $asignatura_id, $grupo_id, $semestre_id]);

if (!$stmtCheck->fetch()) {
    echo json_encode(['success' => false, 'message' => "El estudiante con matrícula $matricula no está inscrito en esta asignación."]);
    exit;
}

// Registrar asistencia para hoy
$fechaHoy = date('Y-m-d');
$horaAhora = date('H:i:s');

// Verificar si ya existe asistencia hoy
$stmtAsistencia = $pdo->prepare("SELECT * FROM asistencias WHERE estudiante_id = ? AND asignacion_id = ? AND fecha = ?");
$stmtAsistencia->execute([$id_estudiante, $asignacion_id, $fechaHoy]);
$existe = $stmtAsistencia->fetch();

if ($existe) {
    echo json_encode(['success' => true, 'message' => 'Asistencia ya registrada.', 'estudiante_id' => $id_estudiante]);
    exit;
}

// Insertar asistencia
$stmtInsert = $pdo->prepare("INSERT INTO asistencias (estudiante_id, asignacion_id, fecha, hora, estado) VALUES (?, ?, ?, ?, ?)");
$insertado = $stmtInsert->execute([$id_estudiante, $asignacion_id, $fechaHoy, $horaAhora, 'Presente']);

if ($insertado) {
    echo json_encode(['success' => true, 'message' => 'Asistencia registrada correctamente.', 'estudiante_id' => $id_estudiante]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al registrar asistencia.']);
}
