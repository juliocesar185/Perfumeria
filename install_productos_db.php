<?php
require 'config/database.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(255) NOT NULL,
        marca VARCHAR(255) NOT NULL,
        categoria VARCHAR(100) NOT NULL,
        tamano VARCHAR(50) NOT NULL,
        precio DECIMAL(10, 2) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Tabla 'productos' creada o verificada exitosamente.\n";

    // Insertar datos de prueba si la tabla está vacía
    $stmt = $pdo->query("SELECT COUNT(*) FROM productos");
    if ($stmt->fetchColumn() == 0) {
        $insertSql = "INSERT INTO productos (nombre, marca, categoria, tamano, precio, stock) VALUES
        ('Chanel N°5', 'Chanel', 'Femenino', '100ml', 150.00, 25),
        ('Dior Sauvage', 'Dior', 'Masculino', '100ml', 120.00, 30),
        ('Black Opium', 'YSL', 'Femenino', '90ml', 135.00, 15),
        ('Acqua di Giò', 'Armani', 'Masculino', '100ml', 110.00, 20),
        ('La Vie Est Belle', 'Lancôme', 'Femenino', '100ml', 140.00, 5),
        ('One Million', 'Paco Rabanne', 'Masculino', '100ml', 125.00, 18)";
        $pdo->exec($insertSql);
        echo "Datos de prueba insertados.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
