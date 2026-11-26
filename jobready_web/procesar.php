<?php
include 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre']);
    $correo = trim($_POST['correo']);
    $asunto = trim($_POST['asunto']);
    $mensaje = trim($_POST['mensaje']);

    if (!empty($nombre) && !empty($correo) && !empty($asunto) && !empty($mensaje)) {
        if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            try {
                $sql = "INSERT INTO contactos (nombre, correo, asunto, mensaje, estado, fecha) VALUES (:nombre, :correo, :asunto, :mensaje, 'pendiente', NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre' => $nombre,
                    ':correo' => $correo,
                    ':asunto' => $asunto,
                    ':mensaje' => $mensaje
                ]);
                echo "<script>alert('¡Mensaje enviado y guardado con éxito!'); window.location.href='contacto.php';</script>";
            } catch (PDOException $e) {
                echo "<script>alert('Error al guardar en la base de datos.'); window.location.href='contacto.php';</script>";
            }
        } else {
            echo "<script>alert('El formato del correo electrónico no es válido.'); window.location.href='contacto.php';</script>";
        }
    } else {
        echo "<script>alert('Todos los campos son obligatorios.'); window.location.href='contacto.php';</script>";
    }
}
?>