<?php
session_start();
require_once 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($usuario === '' || $password === '') {
        header("Location: index.html?error=1");
        exit();
    }

    try {
        // Busca por usuario o correo en la tabla 'usuarios'
        $sql = "SELECT * FROM usuarios WHERE usuario = :u OR correo = :u LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':u' => $usuario]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila) {
            // Detecta si la columna en tu base de datos se llama 'password' o 'contrasena'
            $claveBD = $fila['password'] ?? ($fila['contrasena'] ?? '');

            if (password_verify($password, $claveBD) || $password === $claveBD) {
                $_SESSION['usuario_id'] = $fila['id'];
                $_SESSION['usuario_nombre'] = $fila['nombre'] ?? ($fila['usuario'] ?? $usuario);

                header("Location: entrevista.php");
                exit();
            }
        }

        // Si no coincide, vuelve al index y abre el modal con el aviso rojo
        header("Location: index.html?error=1");
        exit();

    } catch (PDOException $e) {
        // Si la tabla o columnas tienen otro nombre en tu base.sql, te mostrará el detalle exacto
        die("Error en la consulta de login: " . $e->getMessage());
    }
} else {
    header("Location: index.html");
    exit();
}
?>