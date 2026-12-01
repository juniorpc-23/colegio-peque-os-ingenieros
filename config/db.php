<?php
// config/db.php

// 1. CONFIGURAR ZONA HORARIA PARA TODO EL SISTEMA (PERÚ)
date_default_timezone_set('America/Lima');

// 2. CREDENCIALES DE BASE DE DATOS
$host = "localhost";
$user = "root";
$pass = ""; // Tu contraseña de MySQL (vacío por defecto en XAMPP)
$db = "pequenos_ingenieros";

// 3. CREAR CONEXIÓN
$conn = new mysqli($host, $user, $pass, $db);

// 4. VERIFICAR CONEXIÓN Y CONFIGURAR CARACTERES (Tildes y Ñ)
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>