<?php
require_once 'config/database.php';

echo "PROVEEDORES COLUMNS:\n";
try {
    $columns = $pdo->query("DESCRIBE proveedores")->fetchAll(PDO::FETCH_ASSOC);
    print_r($columns);
} catch (Exception $e) {
    echo "TABLE PROVEEDORES DOES NOT EXIST.\n";
}

echo "COMPRAS COLUMNS:\n";
try {
    $columns = $pdo->query("DESCRIBE compras")->fetchAll(PDO::FETCH_ASSOC);
    print_r($columns);
} catch (Exception $e) {
    echo "TABLE COMPRAS DOES NOT EXIST.\n";
}
?>
