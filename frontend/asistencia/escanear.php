<?php
// frontend/asistencia/escanear.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['SuperAdmin', 'Admin', 'Auxiliar', 'Director'])) {
    header("Location: ../../index.php");
    exit();
}

include '../../config/db.php';
include '../includes/header_admin.php'; 
?>

<div class="container mt-2 pb-5">
    
    <!-- CABECERA MÓVIL Y BOTÓN DE SALIDA -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="../admin/dashboard.php" class="btn btn-sm btn-outline-secondary rounded-pill fw-bold shadow-sm">
            <i class="bi bi-arrow-left me-1"></i> Panel
        </a>
        <div class="bg-white px-3 py-1 rounded-pill shadow-sm border text-center">
            <h5 id="reloj_digital" class="fw-bold text-dark font-monospace mb-0" style="letter-spacing: 1px;">--:--:--</h5>
        </div>
    </div>

    <div class="text-center mb-3">
        <h4 class="fw-bold text-primary mb-1"><i class="bi bi-phone-vibrate me-1"></i>Asistencia NFC</h4>
    </div>

    <!-- BOTÓN EXCLUSIVO PARA ACTIVAR EL NFC DEL CELULAR -->
    <div class="row justify-content-center mb-3">
        <div class="col-md-10 col-lg-8 text-center">
            <div id="nfcSupportBox" class="d-none">
                <button id="btnNfcCelular" class="btn btn-success fw-bold px-4 py-3 rounded-pill shadow w-100" onclick="activarNfcCelular()" style="font-size: 1.1rem;">
                    <i class="bi bi-broadcast me-2"></i> INICIAR LECTOR NFC
                </button>
            </div>
            <div id="nfcEstadoMovil" class="badge bg-secondary mt-2 d-none p-2 w-100" style="font-size: 0.9rem;">Lector NFC Inactivo</div>
        </div>
    </div>

    <div class="row justify-content-center g-3">
        
        <!-- TARJETA DE RESULTADOS (Se muestra primero visualmente) -->
        <div class="col-md-5 col-lg-4 order-1 order-md-2">
            <div class="card shadow border-0 h-100 border-top border-success border-4 rounded-4" id="tarjetaResultado">
                <div class="card-body text-center p-3 d-flex flex-column justify-content-center align-items-center">
                    
                    <div class="position-relative mb-2">
                        <img id="resFoto" src="../../assets/fotos_alumnos/default.jpg" class="rounded-circle border border-3 shadow-sm" style="width: 100px; height: 100px; object-fit: cover;">
                        <span id="resIconoFlotante" class="position-absolute bottom-0 start-100 translate-middle p-1 bg-secondary border border-light rounded-circle text-white d-none">
                            <i class="bi bi-hourglass"></i>
                        </span>
                    </div>

                    <h5 id="resNombres" class="fw-bold text-dark mb-0">Esperando...</h5>
                    <p id="resSalon" class="text-muted small mb-2">-</p>
                    
                    <div id="resMensaje" class="w-100 py-2 rounded-3 bg-light text-secondary fw-bold border small">
                        <i class="bi bi-three-dots me-1"></i> Listo para leer chip
                    </div>
                    
                </div>
            </div>
        </div>

        <!-- ENTRADA MANUAL (Oculta por defecto para no sacar el teclado) -->
        <div class="col-md-5 col-lg-4 order-2 order-md-1">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body text-center p-3">
                    <button class="btn btn-outline-primary btn-sm w-100 fw-bold mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseManual">
                        <i class="bi bi-keyboard me-1"></i> Ingreso Manual (DNI / Código)
                    </button>
                    
                    <div class="collapse" id="collapseManual">
                        <p class="text-muted small mb-2">Usa esta opción si el alumno no trae su llavero.</p>
                        <input type="text" id="codigo_barra" class="form-control text-center fw-bold text-primary border-primary" 
                               placeholder="Escribe el DNI o Código..." autocomplete="off">
                        <button class="btn btn-primary btn-sm w-100 mt-2 fw-bold" onclick="procesarManual()">Marcar Asistencia</button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    // 1. RELOJ EN TIEMPO REAL 
    function actualizarReloj() {
        const ahora = new Date();
        let horas = ahora.getHours();
        let minutos = ahora.getMinutes();
        let segundos = ahora.getSeconds();
        let ampm = horas >= 12 ? 'P.M.' : 'A.M.';
        
        horas = horas % 12;
        horas = horas ? horas : 12; 
        
        horas = horas < 10 ? '0' + horas : horas;
        minutos = minutos < 10 ? '0' + minutos : minutos;
        segundos = segundos < 10 ? '0' + segundos : segundos;
        
        let textoHora = horas + ':' + minutos + ':' + segundos + ' ' + ampm;
        document.getElementById('reloj_digital').innerText = textoHora;
    }

    actualizarReloj();
    setInterval(actualizarReloj, 1000);

    // FUNCIÓN PARA EL BOTÓN MANUAL
    function procesarManual() {
        let codigo = document.getElementById('codigo_barra').value.trim();
        if (codigo !== "") {
            procesarEscaneo(codigo);
            document.getElementById('codigo_barra').value = '';
        }
    }

    // DETECTAR EL ENTER DEL TECLADO MANUAL
    document.getElementById('codigo_barra').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault(); 
            procesarManual();
        }
    });

    // DETECTAR SI EL CELULAR SOPORTA WEB NFC REAL
    window.addEventListener('DOMContentLoaded', () => {
        if ('NDEFReader' in window) {
            document.getElementById('nfcSupportBox').classList.remove('d-none');
        }
    });

    // ACTIVAR EL HARDWARE NFC DEL CELULAR ANDROID
    async function activarNfcCelular() {
        const badgeEstado = document.getElementById('nfcEstadoMovil');
        badgeEstado.classList.remove('d-none');
        badgeEstado.className = "badge bg-warning text-dark mt-2 p-2 w-100 shadow-sm";
        badgeEstado.innerHTML = '<i class="bi bi-broadcast me-1"></i> Acercá el llavero NFC...';

        try {
            const ndef = new NDEFReader();
            await ndef.scan();
            
            badgeEstado.className = "badge bg-success mt-2 p-2 w-100 shadow-sm";
            badgeEstado.innerHTML = '<i class="bi bi-check-circle me-1"></i> Lector NFC Activo';

            ndef.onreading = event => {
                // SE ASEGURA DE CONVERTIR A MAYÚSCULAS PARA QUE COINCIDA CON LA BD
                let codigoNfc = event.serialNumber.toUpperCase(); 
                
                if (event.message && event.message.records && event.message.records.length > 0) {
                    const decoder = new TextDecoder();
                    for (const record of event.message.records) {
                        if (record.recordType === "text") {
                            let texto = decoder.decode(record.data);
                            if(texto) codigoNfc = texto.toUpperCase();
                        }
                    }
                }

                if(codigoNfc) {
                    procesarEscaneo(codigoNfc);
                    if (navigator.vibrate) navigator.vibrate(200);
                }
            };

            ndef.onreadingerror = () => {
                badgeEstado.className = "badge bg-danger mt-2 p-2 w-100";
                badgeEstado.innerHTML = '<i class="bi bi-x-circle me-1"></i> Error al leer el chip.';
            };

        } catch (error) {
            badgeEstado.className = "badge bg-danger mt-2 p-2 w-100";
            badgeEstado.innerHTML = '<i class="bi bi-x-circle me-1"></i> Error NFC: ' + error;
        }
    }

    // FUNCIÓN PARA ENVIAR AL BACKEND
    function procesarEscaneo(codigo) {
        document.getElementById('resNombres').innerText = "Buscando...";
        document.getElementById('resSalon').innerText = "-";
        document.getElementById('resMensaje').className = "w-100 py-2 rounded-3 bg-light text-secondary fw-bold border small";
        document.getElementById('resMensaje').innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Procesando...';
        document.getElementById('resIconoFlotante').classList.add('d-none');

        let formData = new FormData();
        formData.append('codigo_barra', codigo); 

        fetch('../../backend/marcar_asistencia.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('resNombres').innerText = data.alumno.nombres + ' ' + data.alumno.apellidos;
                document.getElementById('resSalon').innerText = "Salón: " + data.alumno.salon;
                
                let foto_url = data.alumno.foto ? '../../assets/fotos_alumnos/' + data.alumno.foto : '../../assets/fotos_alumnos/default.jpg';
                document.getElementById('resFoto').src = foto_url;

                let bgColor, textColor, iconClass;
                if (data.asistencia.estado === 'PUNTUAL') {
                    bgColor = 'bg-success bg-opacity-10 border-success'; textColor = 'text-success'; iconClass = 'bi-check-circle-fill text-success';
                } else if (data.asistencia.estado === 'TARDE') {
                    bgColor = 'bg-warning bg-opacity-10 border-warning'; textColor = 'text-dark'; iconClass = 'bi-exclamation-triangle-fill text-warning';
                } else if (data.asistencia.estado === 'SALIDA') {
                    bgColor = 'bg-info bg-opacity-10 border-info'; textColor = 'text-primary'; iconClass = 'bi-box-arrow-right text-info';
                } else {
                    bgColor = 'bg-danger bg-opacity-10 border-danger'; textColor = 'text-danger'; iconClass = 'bi-x-circle-fill text-danger';
                }

                document.getElementById('resMensaje').className = `w-100 py-2 rounded-3 fw-bold border small ${bgColor} ${textColor}`;
                document.getElementById('resMensaje').innerHTML = `<i class="bi ${iconClass} me-2"></i>` + data.mensaje;

                let iconoFlotante = document.getElementById('resIconoFlotante');
                iconoFlotante.className = `position-absolute bottom-0 start-100 translate-middle p-1 border border-light rounded-circle d-flex justify-content-center align-items-center bg-white shadow`;
                iconoFlotante.innerHTML = `<i class="bi ${iconClass} fs-6"></i>`;
                iconoFlotante.classList.remove('d-none');

            } else {
                document.getElementById('resFoto').src = '../../assets/fotos_alumnos/default.jpg';
                document.getElementById('resNombres').innerText = "Estudiante no encontrado";
                document.getElementById('resSalon').innerText = "UID / Código: " + codigo;
                document.getElementById('resMensaje').className = "w-100 py-2 rounded-3 bg-danger bg-opacity-10 text-danger fw-bold border border-danger small";
                document.getElementById('resMensaje').innerHTML = '<i class="bi bi-x-octagon-fill me-1"></i>' + data.mensaje;
                document.getElementById('resIconoFlotante').classList.add('d-none');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('resMensaje').innerText = "Error de conexión.";
        });
    }
</script>
<script>
    // --- MOTOR EN SEGUNDO PLANO PARA ENVIAR WHATSAPP ---
    // Esto llamará al procesador cada 25 segundos para evitar solapamientos y simular comportamiento humano
    setInterval(function() {
        fetch('../../backend/procesar_cola_whatsapp.php')
        .then(response => response.json())
        .then(data => {
            // Se ejecuta en silencio
        })
        .catch(error => console.error("Error motor WhatsApp:", error));
    }, 25000); 
</script>
</body>
</html>