<?php
// install_inventario_db.php
require 'config/database.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS movimientos_inventario (
        id_movimiento INT(11) AUTO_INCREMENT PRIMARY KEY,
        id_producto INT(11) NOT NULL,
        tipo ENUM('Entrada', 'Salida') NOT NULL,
        cantidad INT(11) NOT NULL,
        motivo VARCHAR(255) NOT NULL,
        proveedor VARCHAR(255) DEFAULT NULL,
        fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $pdo->exec($sql);
    echo "Tabla movimientos_inventario creada correctamente o ya existia.";
} catch (PDOException $e) {
    echo "Error al crear la tabla: " . $e->getMessage();
}
?>
