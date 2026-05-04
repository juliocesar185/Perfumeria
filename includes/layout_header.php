<?php
// includes/layout_header.php
require_once 'includes/auth.php';

$nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario');
$rol = htmlspecialchars($_SESSION['usuario_rol'] ?? 'Admin');

// Determinar el archivo actual para marcar el menú activo
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfumería Pro</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
</head>
<body class="app-layout">

    <!-- BARRA LATERAL (SIDEBAR) -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <h2>Perfumería Pro</h2>
        </div>
        
        <nav class="sidebar-nav">
            <?php if (is_admin()): ?>
            <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="ph ph-house"></i>
                Dashboard
            </a>
            <?php endif; ?>
            <a href="productos.php" class="nav-item <?php echo in_array($current_page, ['productos.php', 'producto_form.php']) ? 'active' : ''; ?>">
                <i class="ph ph-package"></i>
                Productos
            </a>
            <?php if (is_admin()): ?>
            <a href="inventario.php" class="nav-item <?php echo in_array($current_page, ['inventario.php', 'registrar_movimiento.php']) ? 'active' : ''; ?>">
                <i class="ph ph-archive-box"></i>
                Inventario
            </a>
            <?php endif; ?>
            <a href="ventas.php" class="nav-item <?php echo $current_page == 'ventas.php' ? 'active' : ''; ?>">
                <i class="ph ph-shopping-cart"></i>
                Ventas
            </a>
            <a href="clientes.php" class="nav-item <?php echo in_array($current_page, ['clientes.php', 'cliente_form.php']) ? 'active' : ''; ?>">
                <i class="ph ph-users"></i>
                Clientes
            </a>
            <?php if (is_admin()): ?>
            <a href="proveedores.php" class="nav-item <?php echo in_array($current_page, ['proveedores.php', 'proveedor_form.php']) ? 'active' : ''; ?>">
                <i class="ph ph-truck"></i>
                Proveedores
            </a>
            <a href="#" class="nav-item">
                <i class="ph ph-chart-bar"></i>
                Reportes
            </a>
            <a href="usuarios.php" class="nav-item <?php echo $current_page == 'usuarios.php' ? 'active' : ''; ?>">
                <i class="ph ph-shield-check"></i>
                Usuarios
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="user-profile">
                <div class="user-avatar">
                   <?php echo strtoupper(substr($nombre, 0, 1)); ?>
                </div>
                <div class="user-info">
                    <span class="user-name"><?php echo $nombre; ?></span>
                    <span class="user-role"><?php echo ucfirst($rol); ?></span>
                </div>
            </div>
            <a href="logout.php" class="btn-logout-sidebar">
                <i class="ph ph-sign-out"></i>
                Cerrar Sesión
            </a>
        </div>
    </aside>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="main-content">
