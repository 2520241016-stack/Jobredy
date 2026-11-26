<?php
require_once 'conexion.php';

$sql = "
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    correo VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO usuarios (nombre, usuario, correo, password)
VALUES ('Gabriel Ramírez', 'admin', 'admin@jobready.com', '1234');
";

$pdo->exec($sql);
echo "✅ Tabla 'usuarios' creada con éxito. Usuario: admin | Contraseña: 1234. Ya puedes borrar este archivo.";
?>