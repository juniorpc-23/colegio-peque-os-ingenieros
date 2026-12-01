<?php
// frontend/profesor/pasar_lista.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CORRECCIÓN SEGUROS: Convertimos a minúscula para evitar problemas en BD
if (!isset($_SESSION['rol']) || strtolower($_SESSION['rol']) !== 'profesor') {
    header("Location: ../../index.php");
    exit();
}

include '../../config/db.php';
include '../includes/header_admin.php';

if (!isset($_GET['curso']) || !isset($_GET['salon'])) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Faltan parámetros. Regrese a Mis Cursos.</div></div>";
    exit;
}

$id_curso = intval($_GET['curso']);
$id_salon = intval($_GET['salon']);
$id_profesor = $_SESSION['usuario_id'];

// 1. Validar que el curso realmente le pertenezca a este profesor
$sql_val = "SELECT c.nombre_curso, gs.nivel, gs.grado, gs.seccion 
            FROM cursos c 
            JOIN grados_secciones gs ON c.id_grado_seccion = gs.id 
            WHERE c.id = $id_curso AND c.id_grado_seccion = $id_salon AND c.id_profesor = $id_profesor";
$res_val = $conn->query($sql_val);

if ($res_val->num_rows == 0) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Error de permisos o curso no encontrado.</div></div>";
    exit;
}
$info_curso = $res_val->fetch_assoc();

// 2. Obtener la lista de alumnos de ese salón
$sql_alumnos = "SELECT id, nombres, apellidos, foto FROM alumnos WHERE id_grado_seccion = $id_salon ORDER BY apellidos ASC";
$res_alumnos = $conn->query($sql_alumnos);

$fecha_hoy = date('Y-m-d');

// 3. Verificar si el profesor ya pasó lista hoy en este curso
$sql_check = "SELECT id FROM asistencia_cursos WHERE id_curso = $id_curso AND fecha = '$fecha_hoy' LIMIT 1";
$ya_tomo_lista = ($conn->query($sql_check)->num_rows > 0);

?>

<div class="container pb-5 mt-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="mis_cursos.php" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left me-1"></i> Volver a mis cursos</a>
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-list-check me-2"></i>Asistencia en Aula</h3>
            <p class="text-muted small">
                <span class="badge bg-primary me-2"><?php echo $info_curso['nombre_curso']; ?></span>
                <span class="badge bg-light text-dark border"><i class="bi bi-door-open-fill me-1"></i> <?php echo $info_curso['nivel'] . " - " . $info_curso['grado'] . "° " . $info_curso['seccion']; ?></span>
                <span class="ms-2 fw-bold"><i class="bi bi-calendar3 me-1"></i> Fecha: <?php echo date('d/m/Y'); ?></span>
            </p>
        </div>
    </div>

    <?php if ($ya_tomo_lista): ?>
        <div class="alert alert-success shadow-sm rounded-3">
            <h5 class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-2"></i>¡Lista completada!</h5>
            <p class="mb-0 small">Ya registraste la asistencia de este salón para el día de hoy.</p>
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <form action="../../backend/guardar_asistencia_aula.php" method="POST">
                    <input type="hidden" name="id_curso" value="<?php echo $id_curso; ?>">
                    <input type="hidden" name="id_salon" value="<?php echo $id_salon; ?>">
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">N°</th>
                                    <th>Alumno</th>
                                    <th class="text-center">Estado (Marcar)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $contador = 1;
                                if($res_alumnos && $res_alumnos->num_rows > 0): 
                                    while($alumno = $res_alumnos->fetch_assoc()):
                                        $foto = !empty($alumno['foto']) ? $alumno['foto'] : 'default.jpg';
                                ?>
                                        <tr>
                                            <td class="ps-4 fw-bold text-muted"><?php echo $contador++; ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="../../assets/fotos_alumnos/<?php echo $foto; ?>" class="rounded-circle me-3 border shadow-sm" width="40" height="40" style="object-fit: cover;">
                                                    <span class="fw-bold text-dark"><?php echo $alumno['apellidos'] . ", " . $alumno['nombres']; ?></span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <!-- P = Presente, F = Falto, T = Tarde -->
                                                    <input type="radio" class="btn-check" name="estado[<?php echo $alumno['id']; ?>]" id="pres_<?php echo $alumno['id']; ?>" value="P" checked>
                                                    <label class="btn btn-outline-success btn-sm" for="pres_<?php echo $alumno['id']; ?>">P</label>

                                                    <input type="radio" class="btn-check" name="estado[<?php echo $alumno['id']; ?>]" id="tarde_<?php echo $alumno['id']; ?>" value="T">
                                                    <label class="btn btn-outline-warning btn-sm text-dark" for="tarde_<?php echo $alumno['id']; ?>">T</label>

                                                    <input type="radio" class="btn-check" name="estado[<?php echo $alumno['id']; ?>]" id="falta_<?php echo $alumno['id']; ?>" value="F">
                                                    <label class="btn btn-outline-danger btn-sm" for="falta_<?php echo $alumno['id']; ?>">F</label>
                                                </div>
                                            </td>
                                        </tr>
                                <?php 
                                    endwhile; 
                                else:
                                ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">No hay alumnos registrados en este salón.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if($res_alumnos->num_rows > 0): ?>
                        <div class="p-3 bg-light border-top text-end">
                            <button type="submit" class="btn btn-primary fw-bold px-4">
                                <i class="bi bi-save me-2"></i>Guardar Asistencia de Hoy
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <div class="mt-3 small text-muted">
            <strong>Leyenda:</strong> <span class="badge bg-success opacity-75">P</span> = Presente | <span class="badge bg-warning text-dark opacity-75">T</span> = Tarde | <span class="badge bg-danger opacity-75">F</span> = Falta
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer_admin.php'; ?>