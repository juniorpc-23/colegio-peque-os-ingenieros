<?php
// backend/reporte_whatsapp.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../config/db.php';

$referencia = isset($_GET['ref']) ? $conn->real_escape_string($_GET['ref']) : '';

$reporte = [
    "enviados" => [],
    "errores" => [],
    "sin_numero" => []
];

// Función para mapear un número de WhatsApp a un Alumno de la Base de datos
function buscarAlumnoPorNumero($conn, $numero_wsp) {
    $num_limpio = substr($numero_wsp, 2); // Quitamos el 51
    $q = $conn->query("SELECT nombres, apellidos, foto FROM alumnos WHERE telefono_apoderado LIKE '%$num_limpio%' LIMIT 1");
    if($q && $q->num_rows > 0) {
        $alum = $q->fetch_assoc();
        return [
            "nombres" => $alum['nombres'] . " " . $alum['apellidos'],
            "foto" => !empty($alum['foto']) ? $alum['foto'] : 'default.jpg'
        ];
    }
    return ["nombres" => "Apoderado Desconocido", "foto" => "default.jpg"];
}

// 1. OBTENER ENVIADOS (Con nombre y foto)
$sql_env = "SELECT numero FROM cola_whatsapp WHERE estado = 'ENVIADO' AND referencia = '$referencia'";
$res_env = $conn->query($sql_env);
if($res_env) {
    while($row = $res_env->fetch_assoc()) {
        $alumno = buscarAlumnoPorNumero($conn, $row['numero']);
        $row['nombres'] = $alumno['nombres'];
        $row['foto'] = $alumno['foto'];
        $reporte["enviados"][] = $row;
    }
}

// 2. OBTENER ERRORES (Con nombre y foto)
$sql_err = "SELECT numero FROM cola_whatsapp WHERE estado = 'ERROR' AND referencia = '$referencia'";
$res_err = $conn->query($sql_err);
if($res_err) {
    while($row = $res_err->fetch_assoc()) {
        $alumno = buscarAlumnoPorNumero($conn, $row['numero']);
        $row['nombres'] = $alumno['nombres'];
        $row['foto'] = $alumno['foto'];
        $reporte["errores"][] = $row;
    }
}

// 3. ALUMNOS SIN NÚMERO
$sql_sin = "SELECT nombres, apellidos, foto FROM alumnos WHERE telefono_apoderado IS NULL OR telefono_apoderado = ''";
$res_sin = $conn->query($sql_sin);
if($res_sin) {
    while($row = $res_sin->fetch_assoc()) {
        $row['foto'] = !empty($row['foto']) ? $row['foto'] : 'default.jpg';
        $reporte["sin_numero"][] = $row;
    }
}

echo json_encode($reporte);
?>