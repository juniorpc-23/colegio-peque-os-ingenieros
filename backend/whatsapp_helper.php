<?php
// backend/whatsapp_helper.php

// Le añadimos $conn como parámetro para que pueda guardar en la base de datos
function enviarWhatsApp($conn, $numero, $mensaje) {
    // 1. Limpiar el número (quitar guiones, espacios, paréntesis)
    $numero = preg_replace('/[^0-9]/', '', $numero);
    
    // 2. Agregar código de país 51 (Perú) si no lo tiene
    // Si tiene 9 dígitos (ej: 999888777), le ponemos el 51 delante.
    if (strlen($numero) == 9) { 
        $numero = "51" . $numero; 
    }

    // Validamos que el número tenga el tamaño correcto después de limpiarlo
    if (!empty($numero) && strlen($numero) >= 11) {
        // En lugar de enviar por CURL, lo ENCOLAMOS en la base de datos al instante
        $sql_cola = "INSERT INTO cola_whatsapp (numero, mensaje, estado) VALUES (?, ?, 'PENDIENTE')";
        $stmt = $conn->prepare($sql_cola);
        
        if ($stmt) {
            $stmt->bind_param("ss", $numero, $mensaje);
            $stmt->execute();
            return true;
        }
    }
    
    return false;
}
?>