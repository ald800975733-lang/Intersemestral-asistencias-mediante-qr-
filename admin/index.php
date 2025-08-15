<?php
session_start();
include '../includes/conexion.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$consultaEstudiantes = $pdo->prepare("SELECT u.id_usuario, u.nombre, e.matricula, e.codigo_qr FROM usuarios u INNER JOIN estudiantes e ON u.id_usuario = e.id_usuario WHERE u.rol = 'estudiante'");
$consultaEstudiantes->execute();
$estudiantes = $consultaEstudiantes->fetchAll();

$consultaAsignaturas = $pdo->prepare("SELECT id_asignatura, nombre FROM asignaturas ORDER BY id_asignatura");
$consultaAsignaturas->execute();
$asignaturas = $consultaAsignaturas->fetchAll();

$consultaGrupos = $pdo->prepare("SELECT id_grupo, nombre FROM grupos ORDER BY nombre");
$consultaGrupos->execute();
$grupos = $consultaGrupos->fetchAll();

$consultaSemestres = $pdo->prepare("SELECT id_semestre, nombre FROM semestres ORDER BY id_semestre");
$consultaSemestres->execute();
$semestres = $consultaSemestres->fetchAll();

$consultaDocentes = $pdo->prepare("SELECT id_usuario, nombre, correo FROM usuarios WHERE rol = 'docente'");
$consultaDocentes->execute();
$docentes = $consultaDocentes->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Administrador</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        section.panel { display: none; margin-top: 20px; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Panel Admin</a>
            <div>
                <span class="navbar-text text-white me-3">Hola, <?= htmlspecialchars($_SESSION['nombre']) ?></span>
                <a href="../logout.php" class="btn btn-danger btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <h2 class="mb-4">Panel de Administración</h2>

        <!-- Botones -->
        <div class="mb-4">
            <button class="btn btn-outline-primary me-2" onclick="showPanel('qr')">Lista de Estudiantes</button>
            <button class="btn btn-outline-success me-2" onclick="showPanel('altaEst')">Dar de Alta Estudiante</button>
            <button class="btn btn-outline-warning me-2" onclick="showPanel('altaDoc')">Dar de Alta Docente</button>
            <button class="btn btn-outline-info me-2" onclick="showPanel('ver')">Lista de Docentes</button>
            <button class="btn btn-outline-danger" onclick="showPanel('eliminar')">Eliminar Usuario</button>
        </div>

        <!-- Panel QR -->
        <section id="qr" class="panel">
            <h3>Códigos QR de Estudiantes</h3>
            <table class="table table-bordered">
                <thead class="table-primary">
                    <tr><th>Nombre</th><th>Matrícula</th><th>Código QR</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($estudiantes as $est): ?>
                        <tr>
                            <td><?= htmlspecialchars($est['nombre']) ?></td>
                            <td><?= htmlspecialchars($est['matricula']) ?></td>
                            <td>
                                <?php if (!empty($est['codigo_qr'])): ?>
                                    <img src="../qr_codes/<?= htmlspecialchars($est['codigo_qr']) ?>" width="80">
                                <?php else: ?>No generado<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
<!-- Panel Alta Estudiante -->
<section id="altaEst" class="panel">
    <h3>Dar de Alta Estudiante</h3>

    <!-- Botón para registrar nuevo estudiante -->
    <div class="mb-4 text-end">
      <a href="registrar_estudiante.php" class="btn btn-primary btn-lg">
        ➕ Registrar nuevo estudiante
      </a>
    </div>

    <form id="formAsignarEstudiante" method="POST">
    <div class="row mb-3">
        <div class="col">
            <label>Estudiante</label>
            <select class="form-select" name="id_usuario" required>
                <option value="">Seleccione</option>
                <?php foreach ($estudiantes as $est): ?>
                    <option value="<?= $est['id_usuario'] ?>"><?= htmlspecialchars($est['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            </div>
            <div class="col">
                <label>Asignatura</label>
                <select class="form-select" name="id_asignatura" required>
                    <?php foreach ($asignaturas as $asig): ?>
                        <option value="<?= $asig['id_asignatura'] ?>"><?= htmlspecialchars($asig['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col">
                <label>Grupo</label>
                <select class="form-select" name="id_grupo" required>
                    <?php foreach ($grupos as $grupo): ?>
                        <option value="<?= $grupo['id_grupo'] ?>"><?= htmlspecialchars($grupo['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col">
                <label>Semestre</label>
                <select class="form-select" name="id_semestre" required>
                    <?php foreach ($semestres as $sem): ?>
                        <option value="<?= $sem['id_semestre'] ?>"><?= htmlspecialchars($sem['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    <button type="submit" class="btn btn-success">Asignar</button>
</form>
            <div id="mensajeAsignacion" class="mt-3"></div>
</section>


       <!-- Panel Alta Docente -->
<section id="altaDoc" class="panel">
    <h3>Dar de Alta Docente</h3>
    <div class="mb-4 text-end">
      <a href="registrar_docente.php" class="btn btn-primary btn-lg">
        ➕ Registrar nuevo docente
      </a>
    </div>

    <form id="form-asignar-docente" method="POST">
        <div class="row mb-3">
            <div class="col">
                <label>Docente</label>
                <select class="form-select" name="id_docente" required>
                    <option value="">Seleccione</option>
                    <?php foreach ($docentes as $doc): ?>
                        <option value="<?= $doc['id_usuario'] ?>"><?= htmlspecialchars($doc['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col">
                <label>Asignatura</label>
                <select class="form-select" name="id_asignatura" required>
                    <option value="">Seleccione</option>
                    <?php foreach ($asignaturas as $asig): ?>
                        <option value="<?= $asig['id_asignatura'] ?>"><?= htmlspecialchars($asig['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col">
                <label>Grupo</label>
                <select class="form-select" name="id_grupo" required>
                    <?php foreach ($grupos as $grupo): ?>
                        <option value="<?= $grupo['id_grupo'] ?>"><?= htmlspecialchars($grupo['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col">
                <label>Semestre</label>
                <select class="form-select" name="id_semestre" required>
                    <option value="">Seleccione</option>
                    <?php foreach ($semestres as $sem): ?>
                        <option value="<?= $sem['id_semestre'] ?>"><?= htmlspecialchars($sem['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button type="submit" class="btn btn-warning">Asignar Docente</button>
</form>

    <!-- Contenedor para mensajes -->
<div id="mensaje-docente" class="mt-3"></div>
</section>



        <!-- Panel Ver -->
        <section id="ver" class="panel">
            <h3>Docentes Registrados</h3>
            <table class="table table-bordered">
                <thead class="table-secondary">
                    <tr><th>Nombre</th><th>Correo</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($docentes as $doc): ?>
                        <tr>
                            <td><?= htmlspecialchars($doc['nombre']) ?></td>
                            <td><?= htmlspecialchars($doc['correo']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <!-- Panel Eliminar -->
        <section id="eliminar" class="panel">
            <h3>Eliminar Usuario</h3>
            <form method="POST" action="eliminar_usuario.php" onsubmit="return confirm('¿Seguro que deseas eliminar este usuario?');">
                <div class="row mb-3">
                    <div class="col">
                        <label>ID del Usuario</label>
                        <input type="number" name="id_usuario" class="form-control" required>
                    </div>
                    <div class="col">
                        <label>Rol</label>
                        <select name="rol" class="form-select" required>
                            <option value="estudiante">Estudiante</option>
                            <option value="docente">Docente</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-danger">Eliminar</button>
            </form>
        </section>
    </div>

    <script>
        function showPanel(id) {
            document.querySelectorAll('.panel').forEach(p => p.style.display = 'none');
            document.getElementById(id).style.display = 'block';
        }

        // Opcional: Mostrar automáticamente estudiantes relacionados
        const asignatura = document.getElementById('asignaturaDoc');
        const grupo = document.getElementById('grupoDoc');
        const semestre = document.getElementById('semestreDoc');
        const lista = document.getElementById('estudiantesAsignados');

        [asignatura, grupo, semestre].forEach(el => {
            el?.addEventListener('change', () => {
                // Aquí puedes hacer una petición AJAX real
                // Por ahora solo lo dejaremos como placeholder:
                lista.innerHTML = '<li class="list-group-item">Cargando estudiantes...</li>';
                setTimeout(() => {
                    lista.innerHTML = `
                        <li class="list-group-item">Estudiante 1</li>
                        <li class="list-group-item">Estudiante 2</li>
                        <li class="list-group-item">Estudiante 3</li>
                    `;
                }, 800);
            });
        });
    </script>
    <script>
document.getElementById('formAsignarEstudiante').addEventListener('submit', function(e) {
    e.preventDefault(); // evitar que el formulario recargue la página

    const form = e.target;
    const formData = new FormData(form);

    fetch('asignar_estudiante.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const mensajeDiv = document.getElementById('mensajeAsignacion');
        if (data.success) {
            mensajeDiv.innerHTML = `<div class="alert alert-success">${data.message}</div>`;
            form.reset();
        } else {
            mensajeDiv.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
        }
    })
    .catch(() => {
        document.getElementById('mensajeAsignacion').innerHTML = `<div class="alert alert-danger">Error de conexión.</div>`;
    });
});
</script>


    <script>
document.getElementById('form-asignar-docente').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);

    fetch('asignar_docente.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        const mensajeDiv = document.getElementById('mensaje-docente');
        mensajeDiv.innerHTML = `<div class="alert alert-${data.status === 'success' ? 'success' : 'danger'}">${data.message}</div>`;
        if(data.status === 'success') {
            this.reset();
            // Opcional: Aquí puedes llamar función para refrescar lista de asignaciones
        }
    })
    .catch(() => {
        document.getElementById('mensaje-docente').innerHTML = '<div class="alert alert-danger">Error de conexión.</div>';
    });
});

</script>


</body>
</html>
