<?php
// update_db.php
require 'config/database.php';

try {
    // Añadimos la columna 'tamano' después de 'categoria' si no existe
    $sql = "ALTER TABLE productos ADD COLUMN tamano VARCHAR(50) NOT NULL DEFAULT '-' AFTER categoria";
    $pdo->exec($sql);
    echo "<div style='color: green; font-family: sans-serif; padding: 20px;'>";
    echo "¡Éxito! La columna 'tamano' ha sido agregada a tu tabla de productos correctamente.<br>";
    echo "Ya puedes regresar al sistema y seguir agregando productos.";
    echo "</div>";
} catch (PDOException $e) {
    // Si la columna ya existe, MySQL lanzará un error SQLSTATE 42S21.
    if ($e->getCode() == '42S21') {
        echo "<div style='color: blue; font-family: sans-serif; padding: 20px;'>";
        echo "La columna 'tamano' ya existe o el error es diferente. <br>Puedes continuar.";
        echo "</div>";
    } else {
        echo "<div style='color: red; font-family: sans-serif; padding: 20px;'>";
        echo "Error al actualizar la base de datos: " . $e->getMessage();
        echo "</div>";
    }
}
?>
