<?php
require 'C:\xampp\htdocs\Perfumeria\config\database.php';

try {
    // 1. Limpiar los usuarios duplicados/dañados
    $pdo->exec("DELETE FROM usuarios");

    // 2. Arreglar la columna de contraseña para que sea un texto largo (VARCHAR) en vez de otra cosa
    $pdo->exec("ALTER TABLE usuarios MODIFY contraseña VARCHAR(255)");

    // 3. Opcional: intentar hacer el email único (puede fallar si la clave ya existe, no importa)
    try {
        $pdo->exec("ALTER TABLE usuarios ADD UNIQUE (email)");
    } catch (Exception $e) { /* Ya es unico */ }

    // 4. Insertar los dos usuarios limpios con el hash BCRYPT (Usando prepared statements para evitar problemas de escape)
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, contraseña, rol) VALUES (?, ?, ?, ?)");
    
    // Admin
    $stmt->execute(['Administrador', 'admin@perfumeria.com', '$2y$10$z2k2/GtisT/kqSGu3mVga.jVn9/uZ2K6reW9Aiu4QNDyar6hKruLO', 'admin']);
    
    // Vendedor
    $stmt->execute(['Vendedor', 'vendedor@perfumeria.com', '$2y$10$dKSWJo5MMVgSqg.xT3yVF.ytt9uVYYZq6x79H79n9VVkn7AeG648O', 'vendedor']);

    echo "BASE DE DATOS REPARADA CON EXITO";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
