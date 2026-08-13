<?php
// frontend/admin/horarios.php
session_start();
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['SuperAdmin', 'Admin', 'Director'])) {
    header("Location: ../../index.php"); exit(); 
}

include '../../config/db.php';
include '../includes/header_admin.php';

// 1. Obtener cursos con su profesor y salón (Alineado a tu cursos.php)
$sql_cursos = "SELECT c.id, c.nombre_curso, gs.nivel, gs.grado, gs.seccion, u.usuario as profesor 
               FROM cursos c
               INNER JOIN grados_secciones gs ON c.id_grado_seccion = gs.id
               INNER JOIN usuarios u ON c.id_profesor = u.id
               ORDER BY gs.nivel DESC, gs.grado ASC, gs.seccion ASC, c.nombre_curso ASC";
$cursos = $conn->query($sql_cursos);

// 2. Obtener la lista de horarios ya armados
$sql_horarios = "SELECT h.id, h.dia_semana, h.hora_inicio, h.hora_fin, 
                 c.nombre_curso, gs.nivel, gs.grado, gs.seccion, u.usuario as profesor 
                 FROM horarios h
                 INNER JOIN cursos c ON h.id_curso = c.id
                 INNER JOIN grados_secciones gs ON c.id_grado_seccion = gs.id
                 INNER JOIN usuarios u ON c.id_profesor = u.id
                 ORDER BY FIELD(h.dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'), h.hora_inicio ASC";
$horarios_guardados = $conn->query($sql_horarios);
?>

<div class="container mt-4 pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0"><i class="bi bi-calendar-week me-2"></i>Gestión de Horarios</h3>
            <p class="text-muted small">Arma el horario escolar evitando cruces de horas.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 border-top border-primary border-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold text-primary mb-0">Asignar Bloque de Hora</h6>
                </div>
                <div class="card-body">
                    <form id="formHorario">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Seleccionar Curso</label>
                            <select name="id_curso" class="form-select" required>
                                <option value="">Seleccione un curso ya creado...</option>
                                <?php 
                                if($cursos && $cursos->num_rows > 0) {
                                    while($c = $cursos->fetch_assoc()) {
                                        // Formato idéntico al de tu sistema
                                        $nombre_completo = $c['nombre_curso'] . " (" . $c['nivel'] . " - " . $c['grado']."° ".$c['seccion'].") - Prof. " . $c['profesor'];
                                        echo "<option value='".$c['id']."'>$nombre_completo</option>"; 
                                    }
                                } else {
                                    echo "<option value='' disabled>Primero debe crear cursos en el menú 'Materias'.</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label class="form-label small fw-bold text-muted">Día de la Semana</label>
                                <select name="dia_semana" class="form-select" required>
                                    <option value="Lunes">Lunes</option>
                                    <option value="Martes">Martes</option>
                                    <option value="Miércoles">Miércoles</option>
                                    <option value="Jueves">Jueves</option>
                                    <option value="Viernes">Viernes</option>
                                </select>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label small fw-bold text-muted">Hora Inicio</label>
                                <input type="time" name="hora_inicio" class="form-control" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label small fw-bold text-muted">Hora Fin</label>
                                <input type="time" name="hora_fin" class="form-control" required>
                            </div>
                        </div>
                        
                        <div id="alertaHorario" class="alert d-none small fw-bold"></div>

                        <div class="d-grid mt-2">
                            <button type="submit" class="btn btn-primary fw-bold"><i class="bi bi-save me-2"></i>Guardar Hora</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Día / Hora</th>
                                    <th>Curso y Profesor</th>
                                    <th>Salón</th>
                                    <th class="text-center"><i class="bi bi-gear"></i></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($horarios_guardados && $horarios_guardados->num_rows > 0): ?>
                                    <?php while($row = $horarios_guardados->fetch_assoc()): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <span class="badge bg-dark mb-1"><?php echo $row['dia_semana']; ?></span><br>
                                                <small class="text-muted fw-bold"><?php echo date('h:i A', strtotime($row['hora_inicio'])) . " - " . date('h:i A', strtotime($row['hora_fin'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-primary"><?php echo $row['nombre_curso']; ?></div>
                                                <div class="small text-secondary"><i class="bi bi-person me-1"></i><?php echo $row['profesor']; ?></div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?php echo $row['nivel'] . " - " . $row['grado']."° ".$row['seccion']; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-danger border-0" onclick="borrarHorario(<?php echo $row['id']; ?>)">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center py-5 text-muted">Aún no hay horarios asignados en el colegio.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('formHorario').addEventListener('submit', function(e) {
        e.preventDefault();
        
        let formData = new FormData(this);
        let alerta = document.getElementById('alertaHorario');
        alerta.className = "alert d-none small fw-bold"; 

        fetch('../../backend/guardar_horario.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            alerta.classList.remove('d-none');
            if (data.status === 'success') {
                alerta.classList.add('alert-success');
                alerta.innerHTML = '<i class="bi bi-check-circle me-2"></i>' + data.mensaje;
                setTimeout(() => location.reload(), 1000); 
            } else {
                alerta.classList.add('alert-danger');
                alerta.innerHTML = '<i class="bi bi-exclamation-triangle me-2"></i>' + data.mensaje;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alerta.classList.remove('d-none');
            alerta.classList.add('alert-danger');
            alerta.innerHTML = 'Error al conectar con el servidor.';
        });
    });

    function borrarHorario(id) {
        if(confirm('¿Estás seguro que deseas eliminar esta hora del horario?')) {
            window.location.href = "../../backend/borrar_horario.php?id=" + id;
        }
    }
</script>
</body>
</html>