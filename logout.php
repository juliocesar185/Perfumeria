<?php
// logout.php
session_start();

// Limpiamos todas las variables de sesión
$_SESSION = array();

// Si se desea destruir la sesión completamente, borramos también la cookie de sesión.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente,
require_once 'config/database.php';
require_once 'includes/auth.php';
registrar_actividad($pdo, "Cerró sesión en el sistema");

// Destruir la sesión.
session_destroy();

// Redirigir a la página de login
header("Location: index.php");
exit();
?>
