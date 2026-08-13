<?php
// backend/guardar_horario.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_curso = $_POST['id_curso'];
    $dia = $_POST['dia_semana'];
    $h_inicio = $_POST['hora_inicio'];
    $h_fin = $_POST['hora_fin'];

    // 1. Validaciones básicas
    if (empty($id_curso) || empty($dia) || empty($h_inicio) || empty($h_fin)) {
        echo json_encode(['status' => 'error', 'mensaje' => 'Todos los campos son obligatorios.']); exit;
    }
    if ($h_inicio >= $h_fin) {
        echo json_encode(['status' => 'error', 'mensaje' => 'La hora de inicio debe ser menor a la hora de fin.']); exit;
    }

    // 2. Obtener de qué profesor y salón estamos hablando (Viajamos por la tabla cursos)
    $sql_datos = "SELECT id_profesor, id_grado_seccion FROM cursos WHERE id = ?";
    $stmt_datos = $conn->prepare($sql_datos);
    $stmt_datos->bind_param("i", $id_curso);
    $stmt_datos->execute();
    $datos_curso = $stmt_datos->get_result()->fetch_assoc();
    
    $id_prof = $datos_curso['id_profesor'];
    $id_salon = $datos_curso['id_grado_seccion'];

    // 3. REGLA DE NEGOCIO: CRUCE DEL PROFESOR
    $sql_prof = "SELECT h.id FROM horarios h 
                 JOIN cursos c ON h.id_curso = c.id 
                 WHERE c.id_profesor = ? AND h.dia_semana = ? 
                 AND (h.hora_inicio < ? AND h.hora_fin > ?)";
    $stmt_prof = $conn->prepare($sql_prof);
    $stmt_prof->bind_param("isss", $id_prof, $dia, $h_fin, $h_inicio);
    $stmt_prof->execute();
    if ($stmt_prof->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'mensaje' => 'El profesor ya dicta clases a esa misma hora en otro salón.']); exit;
    }

    // 4. REGLA DE NEGOCIO: CRUCE DEL SALÓN
    $sql_salon = "SELECT h.id FROM horarios h 
                  JOIN cursos c ON h.id_curso = c.id 
                  WHERE c.id_grado_seccion = ? AND h.dia_semana = ? 
                  AND (h.hora_inicio < ? AND h.hora_fin > ?)";
    $stmt_salon = $conn->prepare($sql_salon);
    $stmt_salon->bind_param("isss", $id_salon, $dia, $h_fin, $h_inicio);
    $stmt_salon->execute();
    if ($stmt_salon->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'mensaje' => 'Este salón ya tiene otro curso asignado a esa misma hora.']); exit;
    }

    // 5. SI NO HAY CRUCES -> GUARDAMOS EL HORARIO
    $sql_insert = "INSERT INTO horarios (id_curso, dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?, ?)";
    $stmt_ins = $conn->prepare($sql_insert);
    $stmt_ins->bind_param("isss", $id_curso, $dia, $h_inicio, $h_fin);

    if ($stmt_ins->execute()) {
        echo json_encode(['status' => 'success', 'mensaje' => 'Hora guardada correctamente en el sistema.']);
    } else {
        echo json_encode(['status' => 'error', 'mensaje' => 'Error BD: ' . $conn->error]);
    }
}