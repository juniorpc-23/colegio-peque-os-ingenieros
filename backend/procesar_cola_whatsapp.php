<?php
// backend/procesar_cola_whatsapp.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../config/db.php';

// ==========================================
// 🧹 AUTO-LIMPIEZA: Borrar historial viejo (15 días)
// ==========================================
$conn->query("DELETE FROM cola_whatsapp WHERE fecha_creacion < DATE_SUB(NOW(), INTERVAL 15 DAY)");

// Reducimos a 2 mensajes por bloque para darles hasta 10 segundos a cada uno sin trabar el servidor
$sql = "SELECT id, numero, mensaje FROM cola_whatsapp WHERE estado = 'PENDIENTE' ORDER BY id ASC LIMIT 2";
$resultado = $conn->query($sql);

if ($resultado->num_rows > 0) {
    
    // Tus credenciales de Green-API
    $idInstance = "7103537629";  
    $apiTokenInstance = "8ea59b0e1bf44a82ae764487d2063947115ca7c99114460e8b"; 
    $url = "https://api.green-api.com/waInstance$idInstance/SendMessage/$apiTokenInstance";

    $enviados = 0;

    while ($fila = $resultado->fetch_assoc()) {
        $id_mensaje = $fila['id'];
        $numero = $fila['numero'];
        $mensaje = $fila['mensaje'];

        // Marcamos temporalmente como 'PROCESANDO'
        $conn->query("UPDATE cola_whatsapp SET estado = 'PROCESANDO' WHERE id = $id_mensaje");

        $data = array(
            'chatId' => $numero . '@c.us',
            'message' => $mensaje
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        
        $respuesta = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Si la API responde OK (código 200), marcamos como ENVIADO
        if ($httpcode == 200) {
            $conn->query("UPDATE cola_whatsapp SET estado = 'ENVIADO' WHERE id = $id_mensaje");
            $enviados++;
        } else {
            // Si hay error, marcamos ERROR
            $conn->query("UPDATE cola_whatsapp SET estado = 'ERROR' WHERE id = $id_mensaje");
        }

        // ==========================================
        // ⏱️ DELAY ANTI-BLOQUEO ALEATORIO (Humanizado)
        // ==========================================
        $tiempo_espera = rand(5, 10);
        sleep($tiempo_espera); 
    }

    echo json_encode(["status" => "success", "msg" => "Procesados $enviados mensajes correctamente."]);
} else {
    echo json_encode(["status" => "info", "msg" => "Cola vacía."]);
}
?>