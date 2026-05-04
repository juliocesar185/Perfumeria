<?php
session_start();

// Si ya hay una sesión activa, redirigir al panel principal
if (isset($_SESSION['usuario_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso | Perfumería Pro</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">

    <div class="login-wrapper">
        
        <!-- Encabezado con logo blanco -->
        <div class="page-header">
            <div class="icon-logo">
                <!-- Icono de escudo con check -->
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M9 12l2 2 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <h1>Perfumería Pro</h1>
            <p>Sistema de Gestión Empresarial</p>
        </div>

        <!-- Tarjeta de Login -->
        <div class="login-card">
            <h2>Iniciar Sesión</h2>

            <?php if (isset($_SESSION['error_login'])): ?>
                <div class="alert-error">
                    <?php 
                        echo $_SESSION['error_login']; 
                        unset($_SESSION['error_login']); // Limpiamos el error
                    ?>
                </div>
            <?php endif; ?>

            <form action="login_process.php" method="POST">
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-container">
                        <!-- Icono de sobre -->
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <input type="email" id="email" name="email" required placeholder="tu@email.com">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <div class="input-container">
                        <!-- Icono de candado -->
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input type="password" id="password" name="password" required placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" class="btn-primary">Iniciar Sesión</button>
            </form>

            <div class="test-users-divider">
                <span>Usuarios de prueba:</span>
            </div>

            <div class="test-badge badge-admin">
                <strong>Administrador</strong>
                Email: admin@perfumeria.com<br>
                Contraseña: admin123
            </div>

            <div class="test-badge badge-vendor">
                <strong>Vendedor</strong>
                Email: vendedor@perfumeria.com<br>
                Contraseña: vendedor123
            </div>

        </div>
    </div>

</body>
</html>
