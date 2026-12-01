<?php
// frontend/profesor/registrar_notas.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
$bimestre_activo = isset($_GET['bimestre']) ? intval($_GET['bimestre']) : 1;

// 1. Validar permisos del curso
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

// 2. Guardar notas si se envió el formulario
$mensaje_exito = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bimestre_post = intval($_POST['bimestre']);
    $notas_post = isset($_POST['nota']) ? $_POST['nota'] : [];

    foreach ($notas_post as $id_alumno => $valor_nota) {
        $id_alumno = intval($id_alumno);
        $nota = floatval($valor_nota);
        
        // Validar rango de 0 a 20
        if ($nota < 0) $nota = 0;
        if ($nota > 20) $nota = 20;

        // Verificar si ya existe nota registrada para este alumno, curso y bimestre
        $chk = $conn->query("SELECT id FROM calificaciones WHERE id_curso = $id_curso AND id_alumno = $id_alumno AND bimestre = $bimestre_post");
        
        if ($chk->num_rows > 0) {
            // Actualizar
            $stmt_upd = $conn->prepare("UPDATE calificaciones SET nota = ? WHERE id_curso = ? AND id_alumno = ? AND bimestre = ?");
            $stmt_upd->bind_param("diii", $nota, $id_curso, $id_alumno, $bimestre_post);
            $stmt_upd->execute();
            $stmt_upd->close();
        } else {
            // Insertar
            $stmt_ins = $conn->prepare("INSERT INTO calificaciones (id_curso, id_alumno, bimestre, nota) VALUES (?, ?, ?, ?)");
            $stmt_ins->bind_param("iiid", $id_curso, $id_alumno, $bimestre_post, $nota);
            $stmt_ins->execute();
            $stmt_ins->close();
        }
    }
    $mensaje_exito = "¡Notas del Bimestre $bimestre_post guardadas correctamente!";
    $bimestre_activo = $bimestre_post;
}

// 3. Obtener alumnos del salón y sus notas actuales para este bimestre
$sql_alumnos = "SELECT a.id, a.nombres, a.apellidos, a.foto, 
                       (SELECT nota FROM calificaciones c WHERE c.id_curso = $id_curso AND c.id_alumno = a.id AND c.bimestre = $bimestre_activo) AS nota_actual
                FROM alumnos a 
                WHERE a.id_grado_seccion = $id_salon 
                ORDER BY a.apellidos ASC";
$res_alumnos = $conn->query($sql_alumnos);
?>

<div class="container pb-5 mt-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="mis_cursos.php" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left me-1"></i> Volver a mis cursos</a>
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-star-fill text-warning me-2"></i>Registro de Calificaciones</h3>
            <p class="text-muted small mb-0">
                <span class="badge bg-primary me-2"><?php echo $info_curso['nombre_curso']; ?></span>
                <span class="badge bg-light text-dark border"><i class="bi bi-door-open-fill me-1"></i> <?php echo $info_curso['nivel'] . " - " . $info_curso['grado'] . "° " . $info_curso['seccion']; ?></span>
            </p>
        </div>
        
        <!-- Selector de Bimestre -->
        <div>
            <form method="GET" action="registrar_notas.php" class="d-flex align-items-center gap-2">
                <input type="hidden" name="curso" value="<?php echo $id_curso; ?>">
                <input type="hidden" name="salon" value="<?php echo $id_salon; ?>">
                <label class="small fw-bold text-muted">Bimestre:</label>
                <select name="bimestre" class="form-select form-select-sm fw-bold text-primary" onchange="this.form.submit()">
                    <option value="1" <?php if($bimestre_activo == 1) echo 'selected'; ?>>I Bimestre</option>
                    <option value="2" <?php if($bimestre_activo == 2) echo 'selected'; ?>>II Bimestre</option>
                    <option value="3" <?php if($bimestre_activo == 3) echo 'selected'; ?>>III Bimestre</option>
                    <option value="4" <?php if($bimestre_activo == 4) echo 'selected'; ?>>IV Bimestre</option>
                </select>
            </form>
        </div>
    </div>

    <?php if (!empty($mensaje_exito)): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><strong>¡Excelente!</strong> <?php echo $mensaje_exito; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <form action="registrar_notas.php?curso=<?php echo $id_curso; ?>&salon=<?php echo $id_salon; ?>" method="POST">
                <input type="hidden" name="bimestre" value="<?php echo $bimestre_activo; ?>">
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="width: 10%;">N°</th>
                                <th style="width: 60%;">Alumno</th>
                                <th class="text-center" style="width: 30%;">Nota (0 a 20)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $contador = 1;
                            if($res_alumnos && $res_alumnos->num_rows > 0): 
                                while($alumno = $res_alumnos->fetch_assoc()):
                                    $foto = !empty($alumno['foto']) ? $alumno['foto'] : 'default.jpg';
                                    $nota_val = ($alumno['nota_actual'] !== null) ? $alumno['nota_actual'] : '';
                            ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-muted"><?php echo $contador++; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="../../assets/fotos_alumnos/<?php echo $foto; ?>" class="rounded-circle me-3 border shadow-sm" width="40" height="40" style="object-fit: cover;" onerror="this.src='../../assets/fotos_alumnos/default.jpg'">
                                                <span class="fw-bold text-dark"><?php echo $alumno['apellidos'] . ", " . $alumno['nombres']; ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <input type="number" step="0.01" min="0" max="20" name="nota[<?php echo $alumno['id']; ?>]" value="<?php echo $nota_val; ?>" class="form-control form-control-sm text-center fw-bold mx-auto" style="width: 90px;" placeholder="--">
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
                        <button type="submit" class="btn btn-success fw-bold px-4">
                            <i class="bi bi-save me-2"></i>Guardar Calificaciones (Bimestre <?php echo $bimestre_activo; ?>)
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer_admin.php'; ?>