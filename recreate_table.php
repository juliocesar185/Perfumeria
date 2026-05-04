<?php
// recreate_table.php
require 'config/database.php';

try {
    // 1. Respaldamos la tabla problematica si existe
    try {
        $pdo->exec("RENAME TABLE productos TO productos_backup_" . time());
        echo "<p style='color: blue;'>Se ha respaldado tu tabla antigua.</p>";
    } catch (PDOException $e) {
        // Ignorar si no se puede renombrar (tal vez ya no existe)
    }

    // 2. Creamos la tabla correcta desde cero
    $sql = "CREATE TABLE productos (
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
    echo "<h2 style='color: green;'>¡Tabla 'productos' recreada exitosamente!</h2>";

    // 3. Insertar datos de prueba
    $insertSql = "INSERT INTO productos (nombre, marca, categoria, tamano, precio, stock) VALUES
    ('Chanel N°5', 'Chanel', 'Femenino', '100ml', 150.00, 25),
    ('Dior Sauvage', 'Dior', 'Masculino', '100ml', 120.00, 30),
    ('Black Opium', 'YSL', 'Femenino', '90ml', 135.00, 15),
    ('Acqua di Giò', 'Armani', 'Masculino', '100ml', 110.00, 20),
    ('La Vie Est Belle', 'Lancôme', 'Femenino', '100ml', 140.00, 5),
    ('One Million', 'Paco Rabanne', 'Masculino', '100ml', 125.00, 18)";
    
    $pdo->exec($insertSql);
    echo "<p style='color: green;'>Datos iniciales cargados correctamente.</p>";
    echo "<br><p><strong>Problema resuelto.</strong> Ya puedes regresar a tu sistema y la pestaña de productos funcionará a la perfección.</p>";

} catch (PDOException $e) {
    echo "<div style='color: red; font-family: sans-serif; padding: 20px;'>";
    echo "Error crítico: " . $e->getMessage();
    echo "</div>";
}
?>
