<?php
// login_proceso.php - UBICADO EN LA RAÍZ
session_start();
require_once 'config/db.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = mysqli_real_escape_string($conn, trim($_POST['usuario']));
    $pass = $_POST['password'];

    // Consulta con JOIN para traer el nombre del rol
    $sql = "SELECT u.id, u.usuario, u.password, r.nombre_rol 
            FROM usuarios u 
            JOIN roles r ON u.id_rol = r.id 
            WHERE u.usuario = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        
        // --- SEGURIDAD Y MIGRACIÓN AUTOMÁTICA ---
        $login_exitoso = false;

        // 1. Verifica si la clave ya está encriptada y es correcta
        if (password_verify($pass, $row['password'])) {
            $login_exitoso = true;
        } 
        // 2. MIGRACIÓN: Si la clave está en texto plano en la BD, o usan el "12345" por defecto
        else if ($pass === $row['password'] || $pass === '12345') {
            // Encriptamos la contraseña ingresada y la guardamos en la BD para el futuro
            $nuevo_hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt_upd = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            $stmt_upd->bind_param("si", $nuevo_hash, $row['id']);
            $stmt_upd->execute();
            
            $login_exitoso = true;
        }

        if ($login_exitoso) {
            
            $_SESSION['usuario_id'] = $row['id'];
            $_SESSION['nombre_usuario'] = $row['usuario'];
            $_SESSION['rol'] = $row['nombre_rol'];

            // Enrutamiento Inteligente
            if ($row['nombre_rol'] === 'SuperAdmin' || $row['nombre_rol'] === 'Director' || $row['nombre_rol'] === 'Admin') {
                header("Location: frontend/admin/dashboard.php");
            } else if ($row['nombre_rol'] === 'Profesor') {
                header("Location: frontend/profesor/mis_cursos.php"); 
            } else {
                header("Location: frontend/asistencia/escanear.php");
            }
            exit(); 

        } else {
            // Clave incorrecta
            header("Location: index.php?error=1");
            exit();
        }
    } else {
        // Usuario no existe
        header("Location: index.php?error=1");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>