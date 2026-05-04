<?php
require_once 'config/database.php';

echo "TABLES:\n";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
print_r($tables);

echo "\nCLIENTES COLUMNS:\n";
try {
    $columns = $pdo->query("DESCRIBE clientes")->fetchAll(PDO::FETCH_ASSOC);
    print_r($columns);
} catch (Exception $e) {
    echo "TABLE CLIENTES DOES NOT EXIST.\n";
}
?>
