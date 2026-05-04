<?php
// ventas.php
require 'includes/auth.php';
require 'config/database.php';

// Filtro de fecha
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'todas';

$whereClause = "1=1";
if ($filter == 'hoy') {
    $whereClause = "DATE(v.fecha) = CURRENT_DATE()";
} elseif ($filter == 'semana') {
    $whereClause = "YEARWEEK(v.fecha, 1) = YEARWEEK(CURRENT_DATE(), 1)";
} elseif ($filter == 'mes') {
    $whereClause = "YEAR(v.fecha) = YEAR(CURRENT_DATE()) AND MONTH(v.fecha) = MONTH(CURRENT_DATE())";
}

$error = null;
try {
    // 1. Obtener KPIs
    $stmtKPI = $pdo->query("
        SELECT 
            SUM(total) as total_ventas,
            COUNT(id_venta) as num_ventas,
            AVG(total) as ticket_promedio
        FROM ventas v
        WHERE $whereClause
    ");
    $kpis = $stmtKPI->fetch();
    
    $total_ventas = $kpis['total_ventas'] ? (float)$kpis['total_ventas'] : 0;
    $num_ventas = $kpis['num_ventas'] ? (int)$kpis['num_ventas'] : 0;
    $ticket_promedio = $kpis['ticket_promedio'] ? (float)$kpis['ticket_promedio'] : 0;

    // 2. Obtener historial de ventas consolidado
    $query = "
        SELECT 
            v.id_venta, 
            v.fecha, 
            v.total, 
            c.nombre as cliente_nombre,
            GROUP_CONCAT(CONCAT(p.nombre, ' x', dv.cantidad) SEPARATOR ', ') as productos_lista
        FROM ventas v
        LEFT JOIN clientes c ON v.id_cliente = c.id_cliente
        LEFT JOIN detalle_venta dv ON v.id_venta = dv.id_venta
        LEFT JOIN productos p ON dv.id_producto = p.id_producto
        WHERE $whereClause
        GROUP BY v.id_venta, v.fecha, v.total, c.nombre
        ORDER BY v.fecha DESC
        LIMIT 50
    ";
    
    // Configurar group concatenaciones más largas por si la lista es grande
    $pdo->exec("SET SESSION group_concat_max_len = 1000000;");
    $stmt = $pdo->query($query);
    $ventas = $stmt->fetchAll();

} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Table') !== false) {
        $error = "Las tablas de ventas, detalle o clientes no existen. Verifica la estructura de la base de datos.";
    } else {
        $error = "Error al cargar los datos: " . $e->getMessage();
    }
    $ventas = [];
    $total_ventas = $num_ventas = $ticket_promedio = 0;
}

require 'includes/layout_header.php';
?>

<div class="page-top-bar" style="margin-bottom: 20px;">
    <h1 class="page-title" style="font-size: 18px; margin-top: 0;">Ventas</h1>
</div>

<?php if ($error): ?>
    <div style="background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- Barra de Filtros y Botón Nueva Venta -->
<div class="toolbar" style="margin-bottom: 20px;">
    <div class="filter-pills-container">
        <a href="?filter=hoy" class="filter-pill <?php echo $filter == 'hoy' ? 'active' : ''; ?>">Hoy</a>
        <a href="?filter=semana" class="filter-pill <?php echo $filter == 'semana' ? 'active' : ''; ?>">Esta Semana</a>
        <a href="?filter=mes" class="filter-pill <?php echo $filter == 'mes' ? 'active' : ''; ?>">Este Mes</a>
        <a href="?filter=todas" class="filter-pill <?php echo $filter == 'todas' ? 'active' : ''; ?>">Todas</a>
    </div>
    <a href="nueva_venta.php" class="btn-primary" style="width: auto;">
        <i class="ph ph-plus"></i> Nueva Venta
    </a>
</div>

<!-- Tarjetas Estadísticas -->
<div class="stat-card-container">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-title">Total Ventas</span>
            <span class="stat-value">$<?php echo number_format($total_ventas, 2); ?></span>
        </div>
        <div class="stat-icon green">
            <i class="ph ph-receipt"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-title">Número de Ventas</span>
            <span class="stat-value"><?php echo $num_ventas; ?></span>
        </div>
        <div class="stat-icon blue">
            <i class="ph ph-calendar-blank"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-title">Ticket Promedio</span>
            <span class="stat-value">$<?php echo number_format($ticket_promedio, 2); ?></span>
        </div>
        <div class="stat-icon purple">
            <i class="ph ph-receipt"></i>
        </div>
    </div>
</div>

<!-- Tabla Historial -->
<div class="inventario-seccion" style="padding: 0;">
    <h2 style="padding: 20px; border-bottom: 1px solid var(--border-color); margin-bottom: 0;">Historial de Ventas</h2>
    
    <div class="data-table-container" style="border: none; border-radius: 0; box-shadow: none;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Productos</th>
                    <th>Total</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($ventas) > 0): ?>
                    <?php foreach ($ventas as $v): ?>
                        <tr>
                            <td style="font-weight: 500;">
                                #<?php echo htmlspecialchars($v['id_venta']); ?>
                            </td>
                            <td style="color: var(--text-muted);">
                                <?php echo date('d/m/Y H:i', strtotime($v['fecha'])); ?>
                            </td>
                            <td>
                                <?php echo !empty($v['cliente_nombre']) ? htmlspecialchars($v['cliente_nombre']) : 'Cliente Anónimo'; ?>
                            </td>
                            <td style="color: var(--text-muted); font-size: 13px;">
                                <?php echo !empty($v['productos_lista']) ? htmlspecialchars($v['productos_lista']) : '-'; ?>
                            </td>
                            <td class="text-success">
                                $<?php echo number_format($v['total'], 2); ?>
                            </td>
                            <td>
                                <span class="badge-status completada">Completada</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">
                            No hay ventas registradas en este periodo.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'includes/layout_footer.php'; ?>
