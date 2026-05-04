<?php
// login_process.php
session_start();

// 1. Incluir el archivo de conexión a la base de datos
require_once 'config/database.php';

// Verificar que los datos del formulario fueron enviados
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $_SESSION['error_login'] = "Por favor, completa ambos campos.";
        header("Location: index.php");
        exit();
    }

    try {
        // 2. Buscar al usuario por correo electrónico
        // Usamos una consulta preparada para seguridad
        $stmt = $pdo->prepare("SELECT id_usuario, nombre, email, contraseña, rol FROM usuarios WHERE email = :email LIMIT 1");
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        
        $usuario = $stmt->fetch();

        // 3. Comprobar si el usuario existe y verificar credenciales
        if ($usuario) {
            // Comprobar la contraseña cifrada
            if (password_verify($password, $usuario['contraseña'])) {
                // Autenticación correcta -> Iniciar sesión
                // Regenerar ID de sesión por seguridad
                session_regenerate_id(true);

                $_SESSION['usuario_id'] = $usuario['id_usuario'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_rol'] = $usuario['rol'];

                require_once 'includes/auth.php'; // Para registrar_actividad
                registrar_actividad($pdo, "Inició sesión en el sistema");

                // Redirigir según el rol
                if ($usuario['rol'] === 'admin') {
                    header("Location: dashboard.php");
                } else {
                    header("Location: ventas.php");
                }
                exit();
            } else {
                // Contraseña incorrecta
                $_SESSION['error_login'] = "Correo o contraseña incorrectos.";
                header("Location: index.php");
                exit();
            }
        } else {
            // Usuario no encontrado
            $_SESSION['error_login'] = "Correo o contraseña incorrectos.";
            header("Location: index.php");
            exit();
        }

    } catch (PDOException $e) {
        // Error de base de datos temporalmente para depurar
        $_SESSION['error_login'] = "Error de BD: " . $e->getMessage();
        header("Location: index.php");
        exit();
    }
} else {
    // Si acceden directamente al archivo por URL, redirigir al login
    header("Location: index.php");
    exit();
}
?>
