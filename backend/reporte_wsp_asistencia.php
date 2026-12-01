<?php
// backend/reporte_wsp_asistencia.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../config/db.php';

$fecha_hoy = date('Y-m-d');
$alumnos = [];

// 1. Obtener a TODOS los alumnos registrados
$sql_alumnos = "SELECT nombres, apellidos, foto, telefono_apoderado FROM alumnos ORDER BY apellidos ASC";
$res_alumnos = $conn->query($sql_alumnos);

if($res_alumnos) {
    while($row = $res_alumnos->fetch_assoc()) {
        $row['foto'] = !empty($row['foto']) ? $row['foto'] : 'default.jpg';
        $row['ingreso_wsp'] = null; 
        $row['salida_wsp'] = null;  
        $alumnos[] = $row;
    }
}

// 2. Obtener SOLO mensajes que contengan palabras de asistencia en la fecha de hoy
$sql_wsp = "SELECT numero, mensaje, estado FROM cola_whatsapp WHERE (mensaje LIKE '%PUNTUAL%' OR mensaje LIKE '%TARDE%' OR mensaje LIKE '%SALIDA%') AND DATE(fecha_creacion) = '$fecha_hoy'";
$res_wsp = $conn->query($sql_wsp);
$mensajes = [];

if($res_wsp) {
    while($row = $res_wsp->fetch_assoc()) {
        $mensajes[] = $row;
    }
}

// 3. Cruzar la lista de alumnos con los mensajes filtrados
foreach($alumnos as &$alum) {
    if(empty($alum['telefono_apoderado'])) continue;
    
    $num_limpio = substr(preg_replace('/[^0-9]/', '', $alum['telefono_apoderado']), -9); 
    $primer_nombre = explode(' ', trim($alum['nombres']))[0];
    
    foreach($mensajes as $msg) {
        if(strpos($msg['numero'], $num_limpio) !== false && stripos($msg['mensaje'], $primer_nombre) !== false) {
            
            if(strpos($msg['mensaje'], 'SALIDA') !== false) {
                $alum['salida_wsp'] = $msg['estado'];
            } elseif(strpos($msg['mensaje'], 'PUNTUAL') !== false || strpos($msg['mensaje'], 'TARDE') !== false) {
                $alum['ingreso_wsp'] = $msg['estado'];
            }
        }
    }
}

echo json_encode($alumnos);
?>