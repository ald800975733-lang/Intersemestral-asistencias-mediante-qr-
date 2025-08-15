

<?php 
session_start();
include '../includes/conexion.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'docente') {
    header('Location: ../index.php');
    exit;
}

$id_usuario = $_SESSION['id_usuario'] ?? null;
if (!$id_usuario) {
    header('Location: ../index.php');
    exit;
}

// Obtener asignaciones del docente
$sqlAsignaciones = "
    SELECT ad.id_asignacion, g.nombre AS nombre_grupo, a.nombre AS nombre_materia
    FROM asignaciones_docente ad
    JOIN grupos g ON ad.grupo_id = g.id_grupo
    JOIN asignaturas a ON ad.asignatura_id = a.id_asignatura
    WHERE ad.docente_id = (SELECT id_docente FROM docentes WHERE id_usuario = ?)
";
$stmt = $pdo->prepare($sqlAsignaciones);
$stmt->execute([$id_usuario]);
$asignaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$asignacionSeleccionada = $_GET['id_asignacion'] ?? null;
$estudiantes = [];
$estadosAsistencia = [];

if ($asignacionSeleccionada) {
    // Obtener detalles de asignacion para buscar estudiantes
    $stmtAsignacionDetalles = $pdo->prepare("
        SELECT asignatura_id, grupo_id, semestre_id
        FROM asignaciones_docente
        WHERE id_asignacion = ?
    ");
    $stmtAsignacionDetalles->execute([$asignacionSeleccionada]);
    $detallesAsignacion = $stmtAsignacionDetalles->fetch(PDO::FETCH_ASSOC);

    if ($detallesAsignacion) {
        $asignatura_id = $detallesAsignacion['asignatura_id'];
        $grupo_id = $detallesAsignacion['grupo_id'];
        $semestre_id = $detallesAsignacion['semestre_id'];

        // Obtener estudiantes inscritos para esa asignatura, grupo y semestre
        $stmtEstudiantes = $pdo->prepare("
            SELECT u.id_usuario, u.nombre, e.id_estudiante
            FROM asignaciones_estudiante ae
            JOIN estudiantes e ON ae.estudiante_id = e.id_estudiante
            JOIN usuarios u ON e.id_usuario = u.id_usuario
            WHERE ae.asignatura_id = ? AND ae.grupo_id = ? AND ae.semestre_id = ?
            ORDER BY u.nombre
        ");
        $stmtEstudiantes->execute([$asignatura_id, $grupo_id, $semestre_id]);
        $estudiantes = $stmtEstudiantes->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener asistencias del día actual para esta asignacion
    $fechaHoy = date('Y-m-d');
    $stmt4 = $pdo->prepare("
        SELECT estudiante_id, estado FROM asistencias
        WHERE asignacion_id = ? AND fecha = ?
    ");
    $stmt4->execute([$asignacionSeleccionada, $fechaHoy]);
    $asistenciasHoy = $stmt4->fetchAll(PDO::FETCH_ASSOC);

    // Por defecto todos no asistieron
    foreach ($estudiantes as $est) {
        $estadosAsistencia[$est['id_estudiante']] = 'No asistió';
    }
    // Marcar los que ya tienen asistencia
    foreach ($asistenciasHoy as $asi) {
        $estadosAsistencia[$asi['estudiante_id']] = $asi['estado'];
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<title>Registrar Asistencia Automática</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  body { background: #f0f2f5; }
  .header {
    background: linear-gradient(90deg, #0d6efd, #084298);
    color: white;
    padding: 20px;
    margin-bottom: 20px;
    border-radius: 10px;
  }
  #video {
    width: 100%;
    max-width: 400px;
    height: 300px;
    border-radius: 10px;
    border: 2px solid #0d6efd;
  }
  .asistencia-presente {
    background-color: #d4edda !important;
  }
  .asistencia-no {
    background-color: #f8d7da !important;
  }
  .estado-asistencia {
    font-weight: 600;
  }
</style>
</head>
<body>
<div class="container mt-4">
  <div class="header d-flex justify-content-between align-items-center">
    <h2>Registrar Asistencia Automática</h2>
    <a href="perfil_docente.php" class="btn btn-light">Volver</a>
  </div>

  <form method="GET" class="mb-4">
    <label for="id_asignacion" class="form-label">Selecciona asignatura y grupo:</label>
    <select name="id_asignacion" id="id_asignacion" class="form-select" onchange="this.form.submit()" required>
      <option value="">-- Selecciona --</option>
      <?php foreach($asignaciones as $a): ?>
      <option value="<?= $a['id_asignacion'] ?>" <?= ($a['id_asignacion'] == $asignacionSeleccionada) ? 'selected' : '' ?>>
        <?= htmlspecialchars($a['nombre_materia']) ?> - <?= htmlspecialchars($a['nombre_grupo']) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if($asignacionSeleccionada): ?>
  <div class="row">
    <div class="col-md-6">
      <h4>Cámara para escanear QR</h4>
      <div id="video"></div>
      <div class="mt-2">
        <button id="btnStart" class="btn btn-primary">Encender Cámara</button>
        <button id="btnStop" class="btn btn-danger" disabled>Detener Cámara</button>
      </div>
      <div id="mensaje" class="mt-3 text-center fw-bold"></div>
    </div>

    <div class="col-md-6">
      <h4>Historial de asistencia (hoy)</h4>
      <table class="table table-bordered table-striped text-center align-middle">
        <thead class="table-primary">
          <tr>
            <th>Estudiante</th>
            <th>Estado</th>
            <th>Fecha</th>
            <th>Hora</th>
          </tr>
        </thead>
        <tbody id="tabla-estudiantes">
          <?php 
          // Para mostrar también fecha y hora, buscamos asistencias de hoy con datos completos
          $stmtHistorial = $pdo->prepare("
            SELECT u.nombre, a.estado, a.fecha, a.hora, e.id_estudiante
            FROM asistencias a
            JOIN estudiantes e ON a.estudiante_id = e.id_estudiante
            JOIN usuarios u ON e.id_usuario = u.id_usuario
            WHERE a.asignacion_id = ? AND a.fecha = ?
          ");
          $stmtHistorial->execute([$asignacionSeleccionada, $fechaHoy]);
          $asistenciasHistorial = $stmtHistorial->fetchAll(PDO::FETCH_ASSOC);

          // Creamos un array para mostrar todos los estudiantes, aunque no hayan asistido (estado: No asistió)
          $listaEstudiantes = [];
          foreach ($estudiantes as $est) {
              $listaEstudiantes[$est['id_estudiante']] = [
                  'nombre' => $est['nombre'],
                  'estado' => 'No asistió',
                  'fecha' => '',
                  'hora' => ''
              ];
          }
          foreach ($asistenciasHistorial as $asi) {
              $listaEstudiantes[$asi['id_estudiante']] = [
                  'nombre' => $asi['nombre'],
                  'estado' => $asi['estado'],
                  'fecha' => $asi['fecha'],
                  'hora' => $asi['hora']
              ];
          }

          foreach ($listaEstudiantes as $id_estudiante => $info) {
              $claseFila = ($info['estado'] === 'Presente') ? 'asistencia-presente' : 'asistencia-no';
          ?>
          <tr id="estudiante-<?= $id_estudiante ?>" class="<?= $claseFila ?>">
            <td><?= htmlspecialchars($info['nombre']) ?></td>
            <td class="estado-asistencia"><?= htmlspecialchars($info['estado']) ?></td>
            <td><?= htmlspecialchars($info['fecha']) ?></td>
            <td><?= htmlspecialchars($info['hora']) ?></td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>

<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
const btnStart = document.getElementById('btnStart');
const btnStop = document.getElementById('btnStop');
const mensaje = document.getElementById('mensaje');

let html5QrcodeScanner;
let camaraActiva = false;
let idAsignacion = <?= json_encode($asignacionSeleccionada) ?>;

btnStart.addEventListener('click', e => {
  e.preventDefault();
  if(camaraActiva) return;

  html5QrcodeScanner = new Html5Qrcode("video");
  Html5Qrcode.getCameras().then(cameras => {
    if(cameras && cameras.length) {
      html5QrcodeScanner.start(
        { facingMode: "environment" }, 
        { fps: 10, qrbox: 250 },
        onScanSuccess
      );
      camaraActiva = true;
      btnStart.disabled = true;
      btnStop.disabled = false;
      mensaje.innerText = "Cámara encendida. Escanea el QR del estudiante.";
    } else {
      mensaje.innerText = "No se encontró cámara compatible.";
    }
  }).catch(err => {
    mensaje.innerText = "Error al acceder a la cámara: " + err;
  });
});

btnStop.addEventListener('click', e => {
  e.preventDefault();
  if(!camaraActiva) return;

  html5QrcodeScanner.stop().then(() => {
    camaraActiva = false;
    btnStart.disabled = false;
    btnStop.disabled = true;
    mensaje.innerText = "Cámara detenida.";
  }).catch(err => {
    mensaje.innerText = "Error al detener cámara: " + err;
  });
});

function onScanSuccess(decodedText) {
  if (!idAsignacion) {
    mensaje.innerText = "Selecciona primero una asignación.";
    return;
  }

  fetch('registrar_asistencia_ajax.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ codigo_qr: decodedText, asignacion_id: idAsignacion })
  })
  .then(res => res.json())
  .then(data => {
    console.log('Respuesta backend:', data);
    if(data.success){
      const estudianteId = data.estudiante_id;
      const filaEstudiante = document.getElementById('estudiante-' + estudianteId);
      if(!filaEstudiante){
        mensaje.innerText = "Estudiante no pertenece a este grupo o código inválido.";
        return;
      }
      if(filaEstudiante.classList.contains('asistencia-presente')){
        mensaje.innerText = "Asistencia ya registrada para este estudiante.";
        return;
      }

      filaEstudiante.classList.remove('asistencia-no');
      filaEstudiante.classList.add('asistencia-presente');
      filaEstudiante.querySelector('.estado-asistencia').innerText = 'Presente';

      // Agregamos fecha y hora actual en la tabla para que se vea el historial actualizado
      const fechaHoy = new Date();
      const fechaStr = fechaHoy.toISOString().split('T')[0];
      const horaStr = fechaHoy.toTimeString().split(' ')[0];
      filaEstudiante.cells[2].innerText = fechaStr;
      filaEstudiante.cells[3].innerText = horaStr;

      mensaje.innerText = `Asistencia registrada para ${filaEstudiante.children[0].innerText}`;
    } else {
      mensaje.innerText = data.message || "Error al registrar asistencia.";
    }
  }).catch(err => {
    mensaje.innerText = "Error en la conexión: " + err;
  });
}
</script>
</body>
</html>
