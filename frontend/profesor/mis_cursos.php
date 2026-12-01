<?php
// frontend/profesor/mis_cursos.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CORRECCIÓN: 'Profesor' con mayúscula inicial para que coincida con la BD
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Profesor') {
    header("Location: ../../index.php");
    exit();
}

include '../../config/db.php';
include '../includes/header_admin.php';

$id_profesor = $_SESSION['usuario_id']; // ID del profesor logueado

// Consulta: Cursos asignados a ESTE profesor
$sql_mis_cursos = "SELECT c.id AS id_curso, c.nombre_curso, 
                          gs.id AS id_salon, gs.nivel, gs.grado, gs.seccion 
                   FROM cursos c 
                   JOIN grados_secciones gs ON c.id_grado_seccion = gs.id 
                   WHERE c.id_profesor = $id_profesor 
                   ORDER BY gs.nivel DESC, gs.grado ASC, gs.seccion ASC";

$res_cursos = $conn->query($sql_mis_cursos);
?>

<div class="container pb-5 mt-4">
    <div class="mb-4">
        <h3 class="fw-bold text-dark"><i class="bi bi-book-half me-2"></i>Mis Cursos Asignados</h3>
        <p class="text-muted small">Selecciona un curso para pasar lista o registrar calificaciones.</p>
    </div>

    <div class="row g-4">
        <?php if($res_cursos && $res_cursos->num_rows > 0): ?>
            <?php while($curso = $res_cursos->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card shadow-sm border-0 h-100 border-top border-primary border-4 rounded-3 hover-shadow transition-all">
                        <div class="card-body p-4">
                            
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <span class="badge bg-light text-primary border border-primary mb-2">
                                        <i class="bi bi-door-open-fill me-1"></i> <?php echo $curso['nivel'] . " - " . $curso['grado'] . "° " . $curso['seccion']; ?>
                                    </span>
                                    <h5 class="fw-bold text-dark mb-0"><?php echo $curso['nombre_curso']; ?></h5>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-2 rounded-circle text-primary">
                                    <i class="bi bi-journal-text fs-4"></i>
                                </div>
                            </div>
                            
                            <hr class="opacity-25">

                                <div class="d-grid gap-2">
                                <!-- Botón para Pasar Lista -->
                                <a href="pasar_lista.php?curso=<?php echo $curso['id_curso']; ?>&salon=<?php echo $curso['id_salon']; ?>" class="btn btn-outline-primary fw-bold">
                                    <i class="bi bi-list-check me-2"></i>Pasar Lista (Aula)
                                </a>
                                
                                <!-- Botón para Calificaciones (AHORA ACTIVO) -->
                                <a href="registrar_notas.php?curso=<?php echo $curso['id_curso']; ?>&salon=<?php echo $curso['id_salon']; ?>" class="btn btn-outline-success fw-bold">
                                    <i class="bi bi-star-fill me-2"></i>Registrar Notas
                                </a>
                            </div>

                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center py-5 shadow-sm border-0 rounded-4">
                    <i class="bi bi-cup-hot fs-1 d-block mb-3 text-secondary"></i>
                    <h5 class="fw-bold">No tienes cursos asignados</h5>
                    <p class="text-muted mb-0">Comunícate con Dirección para que te asignen tu carga horaria.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .hover-shadow:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
    .transition-all { transition: all 0.3s ease; }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer_admin.php'; ?>