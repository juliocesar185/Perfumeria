<?php
require 'C:\xampp\htdocs\Perfumeria\config\database.php';
$stmt = $pdo->query('SELECT id_usuario, email, contraseña, LENGTH(contraseña) as len FROM usuarios');
print_r($stmt->fetchAll());
?>
