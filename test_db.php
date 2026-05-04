<?php
require 'C:\xampp\htdocs\Perfumeria\config\database.php';
$stmt = $pdo->query('DESCRIBE usuarios');
$cols = $stmt->fetchAll();
echo json_encode($cols);
?>
