<?php
require 'C:\xampp\htdocs\Perfumeria\config\database.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables: " . implode(", ", $tables) . "<br>";
    
    foreach ($tables as $table) {
        if (strpos($table, 'venta') !== false || strpos($table, 'compra') !== false || strpos($table, 'detalle') !== false) {
            echo "<b>$table columns:</b><br>";
            $stmt2 = $pdo->query("DESCRIBE $table");
            $cols = $stmt2->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cols as $col) {
                echo "- " . $col['Field'] . " (" . $col['Type'] . ")<br>";
            }
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
