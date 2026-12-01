<?php
// backend/monitor_cola.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../config/db.php';

// 1. AUTO-ACTUALIZAR TABLA (Crea columnas para diferenciar si es Asistencia o Comunicado)
$check = $conn->query("SHOW COLUMNS FROM cola_whatsapp LIKE 'tipo'");
if($check->num_rows == 0) {
    $conn->query("ALTER TABLE cola_whatsapp ADD COLUMN tipo VARCHAR(20) DEFAULT 'ASISTENCIA'");
    $conn->query("ALTER TABLE cola_whatsapp ADD COLUMN referencia VARCHAR(255) DEFAULT 'Asistencia Diaria'");
}

// 2. OBTENER EL TÍTULO DEL ÚLTIMO COMUNICADO
$q_ultimo = $conn->query("SELECT referencia FROM cola_whatsapp WHERE tipo = 'COMUNICADO' ORDER BY id DESC LIMIT 1");
$ultimo_comunicado = ($q_ultimo && $q_ultimo->num_rows > 0) ? $q_ultimo->fetch_assoc()['referencia'] : 'Ninguno';

// 3. CONTAR MÉTRICAS SOLO DE ESE ÚLTIMO COMUNICADO
$pendientes = 0; $enviados = 0; $errores = 0;

if($ultimo_comunicado !== 'Ninguno') {
    $ref_esc = $conn->real_escape_string($ultimo_comunicado);
    
    $q_pend = $conn->query("SELECT COUNT(*) as total FROM cola_whatsapp WHERE referencia = '$ref_esc' AND (estado = 'PENDIENTE' OR estado = 'PROCESANDO')");
    $pendientes = $q_pend->fetch_assoc()['total'] ?? 0;

    $q_env = $conn->query("SELECT COUNT(*) as total FROM cola_whatsapp WHERE referencia = '$ref_esc' AND estado = 'ENVIADO'");
    $enviados = $q_env->fetch_assoc()['total'] ?? 0;

    $q_err = $conn->query("SELECT COUNT(*) as total FROM cola_whatsapp WHERE referencia = '$ref_esc' AND estado = 'ERROR'");
    $errores = $q_err->fetch_assoc()['total'] ?? 0;
}

echo json_encode([
    "ultimo_comunicado" => $ultimo_comunicado,
    "pendientes" => $pendientes,
    "enviados" => $enviados,
    "errores" => $errores
]);
?>