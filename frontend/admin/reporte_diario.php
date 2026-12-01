<?php
// frontend/admin/reporte_diario.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Solo Administradores o Directores
if (!isset($_SESSION['rol']) || in_array(strtolower($_SESSION['rol']), ['profesor', 'padre'])) {
    header("Location: ../../index.php");
    exit();
}

include '../../config/db.php';
include '../includes/header_admin.php';

// Filtro de fecha (Por defecto hoy)
$fecha_filtro = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');


// 1. Calcular Totales del día
$sql_totales = "SELECT 
                    COUNT(a.id) as total_alumnos,
                    SUM(CASE WHEN asis.estado = 'PUNTUAL' THEN 1 ELSE 0 END) as puntuales,
                    SUM(CASE WHEN asis.estado = 'TARDE' THEN 1 ELSE 0 END) as tardanzas,
                    SUM(CASE WHEN asis.estado = 'JUSTIFICADO' THEN 1 ELSE 0 END) as justificados,
                    SUM(CASE WHEN asis.estado = 'FALTA' OR asis.estado IS NULL THEN 1 ELSE 0 END) as faltas
                FROM alumnos a
                LEFT JOIN asistencias asis ON a.id = asis.id_alumno AND asis.fecha = '$fecha_filtro'";
$res_totales = $conn->query($sql_totales);
$totales = $res_totales->fetch_assoc();


// 2. Obtener lista de todos los alumnos y su estado de asistencia ese día
$sql_lista = "SELECT a.dni, a.nombres, a.apellidos, gs.nivel, gs.grado, gs.seccion,
                     asis.hora_llegada, asis.hora_salida, asis.estado, asis.observacion
              FROM alumnos a
              LEFT JOIN grados_secciones gs ON a.id_grado_seccion = gs.id
              LEFT JOIN asistencias asis ON a.id = asis.id_alumno AND asis.fecha = '$fecha_filtro'
              ORDER BY gs.nivel DESC, gs.grado ASC, gs.seccion ASC, a.apellidos ASC";
$res_lista = $conn->query($sql_lista);

?>

<!-- CSS para DataTables y Botones de Exportación -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

<div class="container-fluid pb-5 mt-4 px-lg-5">
    
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-file-earmark-bar-graph-fill me-2 text-primary"></i>Reporte Diario de Asistencia</h3>
            <p class="text-muted small mb-0">Generación de reportes para Dirección y Auxiliares.</p>
        </div>
        
        <form method="GET" action="reporte_diario.php" class="d-flex align-items-center gap-2 bg-white p-2 rounded-3 shadow-sm border">
            <label class="small fw-bold text-muted ms-2"><i class="bi bi-calendar-event me-1"></i> Fecha:</label>
            <input type="date" name="fecha" value="<?php echo $fecha_filtro; ?>" class="form-control form-control-sm border-0 bg-light fw-bold text-primary" onchange="this.form.submit()">
        </form>
    </div>

    <!-- Tarjetas de Resumen -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm bg-primary text-white h-100 rounded-4">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="bg-white bg-opacity-25 p-3 rounded-circle me-3"><i class="bi bi-people-fill fs-4"></i></div>
                    <div>
                        <div class="small opacity-75 fw-bold text-uppercase">Matriculados</div>
                        <h4 class="mb-0 fw-bold"><?php echo $totales['total_alumnos']; ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm bg-success text-white h-100 rounded-4">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="bg-white bg-opacity-25 p-3 rounded-circle me-3"><i class="bi bi-check-circle-fill fs-4"></i></div>
                    <div>
                        <div class="small opacity-75 fw-bold text-uppercase">Puntuales</div>
                        <h4 class="mb-0 fw-bold"><?php echo $totales['puntuales']; ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm bg-warning text-dark h-100 rounded-4">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="bg-white bg-opacity-50 p-3 rounded-circle me-3"><i class="bi bi-clock-history fs-4"></i></div>
                    <div>
                        <div class="small fw-bold text-uppercase" style="opacity: 0.8">Tardanzas</div>
                        <h4 class="mb-0 fw-bold"><?php echo $totales['tardanzas']; ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm bg-danger text-white h-100 rounded-4">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="bg-white bg-opacity-25 p-3 rounded-circle me-3"><i class="bi bi-x-circle-fill fs-4"></i></div>
                    <div>
                        <div class="small opacity-75 fw-bold text-uppercase">Faltas / Ausentes</div>
                        <h4 class="mb-0 fw-bold"><?php echo $totales['faltas']; ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de Reporte Exportable -->
    <div class="card shadow border-0 rounded-4">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table id="tablaReporte" class="table table-hover align-middle table-striped w-100">
                    <thead class="table-dark">
                        <tr>
                            <th>DNI</th>
                            <th>Apellidos y Nombres</th>
                            <th>Nivel</th>
                            <th>Grado y Sec.</th>
                            <th class="text-center">Llegada</th>
                            <th class="text-center">Salida</th>
                            <th class="text-center">Estado</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if($res_lista && $res_lista->num_rows > 0): 
                            while($row = $res_lista->fetch_assoc()):
                                // Lógica de Estados
                                $estado = $row['estado'] ? $row['estado'] : 'FALTA';
                                $badge_class = 'bg-secondary';
                                if($estado == 'PUNTUAL') $badge_class = 'bg-success';
                                if($estado == 'TARDE') $badge_class = 'bg-warning text-dark';
                                if($estado == 'FALTA') $badge_class = 'bg-danger';
                                if($estado == 'JUSTIFICADO') $badge_class = 'bg-info text-dark';

                                $hora_in = $row['hora_llegada'] ? date("h:i A", strtotime($row['hora_llegada'])) : '--:--';
                                $hora_out = $row['hora_salida'] ? date("h:i A", strtotime($row['hora_salida'])) : '--:--';
                        ?>
                        <tr>
                            <td class="fw-bold text-muted"><?php echo $row['dni']; ?></td>
                            <td class="fw-bold text-dark"><?php echo $row['apellidos'] . ', ' . $row['nombres']; ?></td>
                            <td><?php echo $row['nivel']; ?></td>
                            <td><?php echo $row['grado'] . '° "' . $row['seccion'] . '"'; ?></td>
                            <td class="text-center text-success fw-bold"><?php echo $hora_in; ?></td>
                            <td class="text-center text-danger fw-bold"><?php echo $hora_out; ?></td>
                            <td class="text-center">
                                <span class="badge <?php echo $badge_class; ?> px-3 py-2 rounded-pill"><?php echo $estado; ?></span>
                            </td>
                            <td class="small text-muted"><?php echo $row['observacion'] ? $row['observacion'] : '-'; ?></td>
                        </tr>
                        <?php 
                            endwhile; 
                        endif; 
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Scripts necesarios para DataTables y Exportación a PDF/Excel -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

<script>
$(document).ready(function() {
    $('#tablaReporte').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json',
        },
        dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row"<"col-md-6"i><"col-md-6"p>>',
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel-fill me-1"></i> Excel',
                className: 'btn btn-success btn-sm fw-bold',
                title: 'Reporte_Asistencia_Pequeños_Ingenieros_<?php echo $fecha_filtro; ?>'
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="bi bi-file-earmark-pdf-fill me-1"></i> PDF',
                className: 'btn btn-danger btn-sm fw-bold',
                title: 'Reporte de Asistencia - <?php echo $fecha_filtro; ?>',
                orientation: 'landscape',
                pageSize: 'A4',
                customize: function (doc) {
                    doc.styles.title.fontSize = 14;
                    doc.styles.title.alignment = 'left';
                    doc.content[1].table.widths = ['auto','*','auto','auto','auto','auto','auto','*'];
                }
            },
            {
                extend: 'print',
                text: '<i class="bi bi-printer-fill me-1"></i> Imprimir',
                className: 'btn btn-secondary btn-sm fw-bold',
                title: 'Reporte de Asistencia Diario - <?php echo $fecha_filtro; ?>'
            }
        ],
        pageLength: 25,
        ordering: true,
        order: [[ 2, 'desc' ], [ 3, 'asc' ], [ 1, 'asc' ]] // Ordena por Nivel, luego Grado, luego Apellidos
    });
});
</script>

<?php include '../includes/footer_admin.php'; ?>