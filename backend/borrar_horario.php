<?php
// backend/borrar_horario.php
session_start();
include '../config/db.php';

// Verificamos que sea administrador para poder borrar
if (isset($_GET['id']) && in_array($_SESSION['rol'], ['SuperAdmin', 'Admin', 'Director'])) {
    $id = intval($_GET['id']);
    // Borramos el registro usando un ID seguro
    $stmt = $conn->prepare("DELETE FROM horarios WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// Redireccionamos de vuelta a la pantalla de horarios
header("Location: ../frontend/admin/horarios.php");
exit();