CREATE DATABASE IF NOT EXISTS jobready_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jobready_db;

-- Tabla obligatoria de mensajes de contacto con estado y fecha
CREATE TABLE IF NOT EXISTS contactos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    asunto VARCHAR(150) NOT NULL,
    mensaje TEXT NOT NULL,
    estado ENUM('pendiente', 'atendido') DEFAULT 'pendiente',
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tabla para el sistema del proyecto (Simulacros de entrevistas)
CREATE TABLE IF NOT EXISTS simulacros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    puesto_objetivo VARCHAR(100) NOT NULL,
    puntaje INT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);