<?php
// frontend/profesor/mi_horario.php
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'Profesor') {
    header("Location: ../../index.php");
    exit();
}

include '../../config/db.php';
include '../includes/header_admin.php'; 

$id_profesor_logueado = $_SESSION['id'];

// 🟢 CORRECCIÓN: Quitamos gs.nivel de aquí
$sql_horario = "SELECT h.dia_semana, h.hora_inicio, h.hora_fin, 
                       c.nombre_curso, gs.grado, gs.seccion 
                FROM horarios h
                INNER JOIN cursos c ON h.id_curso = c.id
                INNER JOIN grados_secciones gs ON c.id_grado_seccion = gs.id
                WHERE c.id_profesor = ?
                ORDER BY FIELD(h.dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'), h.hora_inicio ASC";

$stmt = $conn->prepare($sql_horario);
$stmt->bind_param("i", $id_profesor_logueado);
$stmt->execute();
$resultado = $stmt->get_result();

$horario_por_dia = [
    'Lunes' => [], 'Martes' => [], 'Miércoles' => [], 'Jueves' => [], 'Viernes' => []
];

while ($fila = $resultado->fetch_assoc()) {
    $horario_por_dia[$fila['dia_semana']][] = $fila;
}
?>

<div class="container mt-4 pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0"><i class="bi bi-calendar3 text-primary me-2"></i>Mi Horario de Clases</h3>
            <p class="text-muted small">Tu agenda semanal asignada por la Dirección.</p>
        </div>
        <div>
            <button class="btn btn-outline-secondary btn-sm shadow-sm" onclick="window.print()"><i class="bi bi-printer me-2"></i>Imprimir</button>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($horario_por_dia as $dia => $clases): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card shadow-sm border-0 h-100 border-top border-primary border-4">
                    <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-dark mb-0 text-uppercase"><?php echo $dia; ?></h6>
                        <span class="badge bg-primary rounded-pill"><?php echo count($clases); ?> bloques</span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (count($clases) > 0): ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($clases as $clase): ?>
                                    <li class="list-group-item p-3">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div class="fw-bold text-primary"><?php echo $clase['nombre_curso']; ?></div>
                                            <span class="badge bg-light text-dark border shadow-sm">
                                                <i class="bi bi-door-open-fill text-warning me-1"></i>
                                                <?php echo $clase['grado']."° ".$clase['seccion']; ?>
                                            </span>
                                        </div>
                                        <div class="text-muted small fw-bold font-monospace">
                                            <i class="bi bi-clock me-1 text-secondary"></i>
                                            <?php echo date('h:i A', strtotime($clase['hora_inicio'])) . " - " . date('h:i A', strtotime($clase['hora_fin'])); ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="p-4 text-center text-muted">
                                <i class="bi bi-cup-hot fs-2 d-block mb-2 opacity-50"></i>
                                <small>Día libre. No tienes clases asignadas.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
    @media print {
        .navbar, button { display: none !important; }
        .card { border: 1px solid #ccc !important; box-shadow: none !important; page-break-inside: avoid; }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>