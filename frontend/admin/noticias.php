<?php
// frontend/admin/noticias.php
include '../../config/db.php';
include '../includes/header_admin.php';

$sql = "SELECT * FROM noticias ORDER BY fecha_creacion DESC";
$resultado = $conn->query($sql);
?>

<div class="container pb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0"><i class="bi bi-newspaper me-2"></i>Gestión de Comunicados</h3>
            <p class="text-muted small">Noticias visibles en el Portal de Padres y envíos de WhatsApp.</p>
        </div>
        <button class="btn btn-primary shadow-sm" onclick="abrirModal()">
            <i class="bi bi-plus-lg me-2"></i>Nueva Publicación
        </button>
    </div>

    <!-- Monitor Específico del Último Comunicado -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="mb-2 text-primary fw-bold small text-uppercase">
                <i class="bi bi-broadcast"></i> Reporte del último comunicado enviado:
            </div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <div class="mb-3 mb-md-0">
                    <span class="fw-bold text-dark fs-5" id="titulo_ultimo_comunicado">Cargando...</span>
                    <br>
                    <small class="text-muted" id="estado_cola">Revisando cola...</small>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <div class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-3 py-2">
                        <i class="bi bi-hourglass-split me-1"></i> Pendientes: <span id="pendientes_count" class="fw-bold fs-6">0</span>
                    </div>
                    <div class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-2">
                        <i class="bi bi-check-all me-1"></i> Enviados: <span id="enviados_count" class="fw-bold fs-6">0</span>
                    </div>
                    <div class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-3 py-2">
                        <i class="bi bi-x-circle me-1"></i> Errores: <span id="errores_count" class="fw-bold fs-6">0</span>
                    </div>
                    <button class="btn btn-sm btn-outline-primary rounded-pill ms-md-2 fw-bold" onclick="abrirReporte()">
                        <i class="bi bi-list-check me-1"></i> Ver Detalle
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Imagen</th>
                            <th>Título</th>
                            <th style="width: 35%;">Descripción</th>
                            <th class="text-center">Tipo</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($resultado->num_rows > 0): ?>
                            <?php while($row = $resultado->fetch_assoc()): ?>
                                <?php 
                                    $bg = "bg-info text-dark";
                                    if($row['tipo'] == 'alerta') $bg = "bg-danger";
                                    if($row['tipo'] == 'evento') $bg = "bg-warning text-dark";

                                    $img_src = !empty($row['imagen']) 
                                        ? "../../assets/uploads/noticias/".$row['imagen'] 
                                        : "https://via.placeholder.com/80?text=Sin+Foto";
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <img src="<?php echo $img_src; ?>" class="rounded border" style="width: 60px; height: 60px; object-fit: cover;">
                                    </td>
                                    <td class="fw-bold"><?php echo $row['titulo']; ?></td>
                                    <td>
                                        <small class="text-muted text-truncate d-block" style="max-width: 350px;">
                                            <?php echo $row['descripcion']; ?>
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?php echo $bg; ?>"><?php echo ucfirst($row['tipo']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary border-0" 
                                                onclick="editar('<?php echo $row['id']; ?>', '<?php echo addslashes($row['titulo']); ?>', '<?php echo addslashes($row['descripcion']); ?>', '<?php echo $row['tipo']; ?>')">
                                            <i class="bi bi-pencil-square fs-5"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger border-0" onclick="eliminar(<?php echo $row['id']; ?>)">
                                            <i class="bi bi-trash fs-5"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-5">No hay noticias publicadas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Nueva Publicación -->
<div class="modal fade" id="modalNoticia" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold" id="tituloModal"><i class="bi bi-pencil-square me-2"></i>Nueva Publicación</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="../../backend/gestion_noticias.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" id="accion" value="crear">
                <div class="modal-body bg-light">
                    <input type="hidden" name="id" id="noticia_id">
                    
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-secondary">Título del Comunicado</label>
                                <input type="text" name="titulo" id="titulo" class="form-control" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold small text-secondary">Tipo</label>
                                    <select name="tipo" id="tipo" class="form-select">
                                        <option value="info">Información</option>
                                        <option value="alerta">Alerta</option>
                                        <option value="evento">Evento</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold small text-secondary">Imagen (Opcional)</label>
                                    <input type="file" name="imagen" class="form-control form-control-sm" accept="image/*">
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small text-secondary">Descripción / Contenido</label>
                                <textarea name="descripcion" id="descripcion" class="form-control" rows="4" required></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="card border-success border-2 shadow-sm" id="cajaWhatsapp">
                        <div class="card-body p-3">
                            <div class="form-check form-switch d-flex align-items-center mb-2">
                                <input class="form-check-input fs-4 mt-0 me-3" type="checkbox" role="switch" id="enviar_whatsapp" name="enviar_whatsapp" value="1">
                                <label class="form-check-label fw-bold text-success" for="enviar_whatsapp">
                                    Notificar masivamente por WhatsApp
                                </label>
                            </div>
                            <small class="text-muted d-block ms-5">
                                Se enviará a todos los apoderados (1 por familia).
                            </small>
                        </div>
                    </div>

                </div>
                <div class="modal-footer bg-white border-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4"><i class="bi bi-save me-2"></i>Guardar y Publicar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Reporte Detallado -->
<div class="modal fade" id="modalReporte" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-person me-2"></i>Detalle de Entrega</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                
                <h6 class="fw-bold text-success mb-3 border-bottom pb-2"><i class="bi bi-check-all me-1"></i> Entregados con Éxito</h6>
                <div id="listaEnviados" class="mb-4">
                    <div class="text-center text-muted small">Cargando...</div>
                </div>

                <h6 class="fw-bold text-danger mb-3 border-bottom pb-2"><i class="bi bi-x-circle me-1"></i> Fallidos (Revisar Número)</h6>
                <div id="listaErrores" class="mb-4">
                    <div class="text-center text-muted small">Cargando...</div>
                </div>

                <h6 class="fw-bold text-warning mb-3 border-bottom pb-2"><i class="bi bi-exclamation-triangle me-1"></i> Apoderados Sin Teléfono</h6>
                <div id="listaSinNumero">
                    <div class="text-center text-muted small">Cargando...</div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const myModal = new bootstrap.Modal(document.getElementById('modalNoticia'));
    const modalRep = new bootstrap.Modal(document.getElementById('modalReporte'));
    let tituloGlobalReferencia = "";

    function abrirModal() {
        document.getElementById('accion').value = "crear";
        document.getElementById('noticia_id').value = "";
        document.getElementById('titulo').value = "";
        document.getElementById('descripcion').value = "";
        document.getElementById('tipo').value = "info";
        document.getElementById('tituloModal').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Nueva Publicación';
        
        document.getElementById('cajaWhatsapp').style.display = 'block';
        document.getElementById('enviar_whatsapp').checked = false;
        myModal.show();
    }

    function editar(id, titulo, desc, tipo) {
        document.getElementById('accion').value = "editar";
        document.getElementById('noticia_id').value = id;
        document.getElementById('titulo').value = titulo;
        document.getElementById('descripcion').value = desc;
        document.getElementById('tipo').value = tipo;
        document.getElementById('tituloModal').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Editar Publicación';
        
        document.getElementById('cajaWhatsapp').style.display = 'none';
        document.getElementById('enviar_whatsapp').checked = false;
        myModal.show();
    }

    function eliminar(id) {
        if(confirm('¿Seguro que deseas eliminar esta noticia?')) {
            window.location.href = `../../backend/gestion_noticias.php?accion=borrar&id=${id}`;
        }
    }

    // --- MONITOR DE COLA ---
    function revisarCola() {
        fetch('../../backend/monitor_cola.php')
        .then(res => res.json())
        .then(data => {
            tituloGlobalReferencia = data.ultimo_comunicado;
            document.getElementById('titulo_ultimo_comunicado').innerText = (data.ultimo_comunicado !== "Ninguno") ? `"${data.ultimo_comunicado}"` : "Sin comunicados recientes";
            
            document.getElementById('pendientes_count').innerText = data.pendientes;
            document.getElementById('enviados_count').innerText = data.enviados;
            document.getElementById('errores_count').innerText = data.errores;
            
            if(data.pendientes > 0) {
                document.getElementById('estado_cola').innerHTML = "<span class='text-warning fw-bold'>Enviando en segundo plano...</span>";
            } else {
                document.getElementById('estado_cola').innerText = "Todos los envíos completados.";
            }
        }).catch(err => console.log("Esperando monitor..."));
    }
    
    setInterval(revisarCola, 5000);
    revisarCola();

    // Motor para procesar la cola silenciosamente
    setInterval(function() {
        fetch('../../backend/procesar_cola_whatsapp.php')
        .then(response => response.json())
        .then(data => {})
        .catch(error => console.error("Error motor WhatsApp:", error));
    }, 15000); 

    // --- REPORTE DETALLADO (Ahora recibe el nombre del comunicado) ---
    function abrirReporte() {
        modalRep.show();
        let url = '../../backend/reporte_whatsapp.php?ref=' + encodeURIComponent(tituloGlobalReferencia);
        
        fetch(url)
        .then(res => res.json())
        .then(data => {
            // Llenar Enviados
            let htmlEnv = '';
            if(data.enviados.length === 0) {
                htmlEnv = '<div class="alert alert-light py-2 small border text-center">Aún no hay mensajes entregados.</div>';
            } else {
                data.enviados.forEach(e => {
                    htmlEnv += `<div class="d-flex align-items-center bg-white p-2 border rounded mb-2">
                                    <img src="../../assets/fotos_alumnos/${e.foto}" onerror="this.src='../../assets/fotos_alumnos/default.jpg'" class="rounded-circle me-3 border" style="width:40px; height:40px; object-fit:cover;">
                                    <div>
                                        <div class="fw-bold text-dark small">${e.nombres}</div>
                                        <div class="text-success" style="font-size:0.75rem;"><i class="bi bi-check2-all"></i> Enviado a: ${e.numero}</div>
                                    </div>
                                </div>`;
                });
            }
            document.getElementById('listaEnviados').innerHTML = htmlEnv;

            // Llenar Errores
            let htmlErr = '';
            if(data.errores.length === 0) {
                htmlErr = '<div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i> 0 Fallos.</div>';
            } else {
                data.errores.forEach(e => {
                    htmlErr += `<div class="d-flex align-items-center bg-white p-2 border rounded mb-2">
                                    <img src="../../assets/fotos_alumnos/${e.foto}" onerror="this.src='../../assets/fotos_alumnos/default.jpg'" class="rounded-circle me-3 border" style="width:40px; height:40px; object-fit:cover;">
                                    <div>
                                        <div class="fw-bold text-dark small">${e.nombres}</div>
                                        <div class="text-danger" style="font-size:0.75rem;"><i class="bi bi-x-circle"></i> Falló en: ${e.numero}</div>
                                    </div>
                                </div>`;
                });
            }
            document.getElementById('listaErrores').innerHTML = htmlErr;

            // Llenar Sin Número
            let htmlSin = '';
            if(data.sin_numero.length === 0) {
                htmlSin = '<div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i> Todos tienen teléfono.</div>';
            } else {
                data.sin_numero.forEach(e => {
                    htmlSin += `<div class="d-flex align-items-center bg-white p-2 border rounded mb-2">
                                    <img src="../../assets/fotos_alumnos/${e.foto}" onerror="this.src='../../assets/fotos_alumnos/default.jpg'" class="rounded-circle me-3 border" style="width:40px; height:40px; object-fit:cover;">
                                    <div>
                                        <div class="fw-bold text-dark small">${e.nombres}</div>
                                        <div class="text-warning text-dark" style="font-size:0.75rem;"><i class="bi bi-telephone-x me-1"></i> Falta actualizar N°</div>
                                    </div>
                                </div>`;
                });
            }
            document.getElementById('listaSinNumero').innerHTML = htmlSin;
        }).catch(err => {
            document.getElementById('listaEnviados').innerHTML = "Error al cargar.";
            document.getElementById('listaErrores').innerHTML = "Error al cargar.";
            document.getElementById('listaSinNumero').innerHTML = "Error al cargar.";
        });
    }
</script>
</body>
</html>