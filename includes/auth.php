<?php
// includes/auth.php
session_start(); // Inicia o reanuda la sesión

// Verifica si el usuario no tiene una sesión activa
if (!isset($_SESSION['usuario_id']) || empty($_SESSION['usuario_id'])) {
    // Redirigir al inicio (login) si no está autenticado
    header("Location: index.php");
    exit();
}

// Función para verificar si es admin
function is_admin() {
    return isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin';
}

// Función para forzar que solo admin pueda entrar a la página actual
function require_admin() {
    if (!is_admin()) {
        header("Location: dashboard.php"); // Redirigir si no es admin
        exit();
    }
}

// Función para verificar permisos de módulos
function check_permission($modulo) {
    if (is_admin()) return true; // Admin puede todo
    
    // Vendedor solo puede acceder a estos módulos
    $modulos_vendedor = ['productos', 'inventario_ver', 'ventas', 'clientes'];
    return in_array($modulo, $modulos_vendedor);
}

// Función para registrar actividad
function registrar_actividad($pdo, $descripcion) {
    if (isset($_SESSION['usuario_id'])) {
        try {
            $stmt = $pdo->prepare("INSERT INTO actividad_sistema (usuario_id, descripcion) VALUES (?, ?)");
            $stmt->execute([$_SESSION['usuario_id'], $descripcion]);
        } catch (PDOException $e) {
            // Ignorar errores de log silenciosamente
        }
    }
}
?>
