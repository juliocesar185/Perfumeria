<?php
require 'C:\xampp\htdocs\Perfumeria\config\database.php';

try {
    // 1. Añadir columnas estado y fecha_creacion a usuarios
    try {
        $pdo->exec("ALTER TABLE usuarios ADD estado ENUM('Activo', 'Inactivo') DEFAULT 'Activo'");
        echo "Columna 'estado' añadida a usuarios.<br>";
    } catch (PDOException $e) {
        echo "La columna 'estado' probablemente ya existe: " . $e->getMessage() . "<br>";
    }

    try {
        $pdo->exec("ALTER TABLE usuarios ADD fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP");
        echo "Columna 'fecha_creacion' añadida a usuarios.<br>";
    } catch (PDOException $e) {
        echo "La columna 'fecha_creacion' probablemente ya existe: " . $e->getMessage() . "<br>";
    }

    // 2. Crear tabla actividad_sistema
    $sql_actividad = "
    CREATE TABLE IF NOT EXISTS actividad_sistema (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT(70) NOT NULL,
        descripcion VARCHAR(255) NOT NULL,
        fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $pdo->exec($sql_actividad);
    echo "Tabla 'actividad_sistema' creada/verificada correctamente.<br>";

    echo "<b>Actualización de base de datos completada.</b>";

} catch (PDOException $e) {
    echo "<b>ERROR CRÍTICO:</b> " . $e->getMessage();
}
?>
