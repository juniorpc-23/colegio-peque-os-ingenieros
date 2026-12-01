<?php
// backend/gestion_noticias.php
session_start();
include '../config/db.php';

if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['SuperAdmin', 'Admin', 'Director'])) {
    die("Acceso no autorizado");
}

// ---------------------------------------------------------
// CREAR NUEVA NOTICIA
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'crear') {
    
    $titulo = $conn->real_escape_string(trim($_POST['titulo']));
    $tipo = $conn->real_escape_string($_POST['tipo']);
    $descripcion = $conn->real_escape_string(trim($_POST['descripcion']));
    $nombre_foto = "";
    
    $enviar_whatsapp = isset($_POST['enviar_whatsapp']) ? $_POST['enviar_whatsapp'] : 0;

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        $directorio = "../assets/uploads/noticias/";
        if (!file_exists($directorio)) { mkdir($directorio, 0777, true); }
        $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
        $nombre_archivo = "noticia_" . time() . "." . $ext; 
        if(move_uploaded_file($_FILES['imagen']['tmp_name'], $directorio . $nombre_archivo)){
            $nombre_foto = $nombre_archivo;
        }
    }

    $sql = "INSERT INTO noticias (titulo, descripcion, tipo, imagen) VALUES ('$titulo', '$descripcion', '$tipo', '$nombre_foto')";
    
    if ($conn->query($sql) === TRUE) {
        
        if ($enviar_whatsapp == 1) {
            $icono = ($tipo == 'alerta') ? "🚨" : (($tipo == 'evento') ? "📅" : "📢");
            $mensaje_wsp = "🏫 *COLEGIO PEQUEÑOS INGENIEROS*\n";
            $mensaje_wsp .= "$icono *" . strtoupper($_POST['titulo']) . "*\n\n";
            $mensaje_wsp .= trim($_POST['descripcion']) . "\n\n";
            $mensaje_wsp .= "_Puedes ver más detalles en tu Portal de Familia._";

            $sql_padres = "SELECT DISTINCT telefono_apoderado FROM alumnos WHERE telefono_apoderado IS NOT NULL AND telefono_apoderado != ''";
            $res_padres = $conn->query($sql_padres);

            if ($res_padres->num_rows > 0) {
                // AQUÍ LE DECIMOS QUE ES UN COMUNICADO Y LE PASAMOS EL TÍTULO
                $stmt_cola = $conn->prepare("INSERT INTO cola_whatsapp (numero, mensaje, estado, tipo, referencia) VALUES (?, ?, 'PENDIENTE', 'COMUNICADO', ?)");
                
                while ($padre = $res_padres->fetch_assoc()) {
                    $numero = preg_replace('/[^0-9]/', '', $padre['telefono_apoderado']);
                    if (strlen($numero) == 9) { $numero = "51" . $numero; } 
                    
                    if (strlen($numero) >= 11) {
                        $stmt_cola->bind_param("sss", $numero, $mensaje_wsp, $titulo);
                        $stmt_cola->execute();
                    }
                }
            }
        }
        header("Location: ../frontend/admin/noticias.php?msg=noticia_ok");
    } else {
        echo "Error: " . $conn->error;
    }
    exit();
}

// ---------------------------------------------------------
// EDITAR NOTICIA
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'editar') {
    $id = intval($_POST['id']);
    $titulo = $conn->real_escape_string(trim($_POST['titulo']));
    $tipo = $conn->real_escape_string($_POST['tipo']);
    $descripcion = $conn->real_escape_string(trim($_POST['descripcion']));

    $sql = "UPDATE noticias SET titulo='$titulo', descripcion='$descripcion', tipo='$tipo' WHERE id=$id";
    $conn->query($sql);
    
    header("Location: ../frontend/admin/noticias.php?msg=noticia_editada");
    exit();
}

// ---------------------------------------------------------
// BORRAR NOTICIA
// ---------------------------------------------------------
if (isset($_GET['accion']) && $_GET['accion'] == 'borrar' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $res = $conn->query("SELECT imagen FROM noticias WHERE id = $id");
    if($res->num_rows > 0) {
        $img = $res->fetch_assoc()['imagen'];
        if(!empty($img) && file_exists("../assets/uploads/noticias/".$img)) {
            unlink("../assets/uploads/noticias/".$img);
        }
    }
    $conn->query("DELETE FROM noticias WHERE id = $id");
    header("Location: ../frontend/admin/noticias.php?msg=noticia_borrada");
    exit();
}

header("Location: ../frontend/admin/noticias.php");
exit();
?>