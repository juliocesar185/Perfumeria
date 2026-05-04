<?php
// inventario.php
require 'includes/auth.php';
require_admin(); // Solo admins
require 'config/database.php';

// 1. Obtener métricas rápidas
$stockTotal = 0;
$productosBajoStock = 0;
$movimientosMes = 0;

try {
    // Stock Total
    $stmt = $pdo->query("SELECT SUM(stock) as total FROM productos");
    $row = $stmt->fetch();
    $stockTotal = $row['total'] ? (int)$row['total'] : 0;
    
    // Productos bajo stock
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM productos WHERE stock <= 5");
    $row = $stmt->fetch();
    $productosBajoStock = $row['count'] ? (int)$row['count'] : 0;
    
    // Movimientos del mes
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM movimientos_inventario WHERE MONTH(fecha) = MONTH(CURRENT_DATE()) AND YEAR(fecha) = YEAR(CURRENT_DATE())");
    $row = $stmt->fetch();
    $movimientosMes = $row['count'] ? (int)$row['count'] : 0;
    
    // 2. Obtener el historial completo de movimientos
    $stmt = $pdo->query("
        SELECT m.*, p.nombre as nombre_producto 
        FROM movimientos_inventario m 
        JOIN productos p ON m.id_producto = p.id_producto 
        ORDER BY m.fecha DESC 
        LIMIT 50
    ");
    $movimientos = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error al cargar datos del inventario: " . $e->getMessage();
    $movimientos = [];
}

require 'includes/layout_header.php';
?>

<div class="page-top-bar" style="margin-bottom: 20px;">
    <h1 class="page-title" style="font-size: 18px; margin-top: 0;">Gestión de Inventario</h1>
    <a href="registrar_movimiento.php" class="btn-primary" style="width: auto;">
        <i class="ph ph-plus"></i> Registrar Movimiento
    </a>
</div>

<?php if (isset($error)): ?>
    <div style="background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
        <?php echo mb_convert_encoding($error, 'UTF-8', 'ISO-8859-1'); ?>
    </div>
<?php endif; ?>

<!-- Tarjetas Estadísticas -->
<div class="stat-card-container">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-title">Stock Total</span>
            <span class="stat-value"><?php echo $stockTotal; ?></span>
        </div>
        <div class="stat-icon blue">
            <i class="ph ph-trend-up"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-title">Productos Bajo Stock</span>
            <span class="stat-value <?php echo $productosBajoStock > 0 ? 'low-stock' : ''; ?>"><?php echo $productosBajoStock; ?></span>
        </div>
        <div class="stat-icon red">
            <i class="ph ph-trend-down"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-title">Movimientos del Mes</span>
            <span class="stat-value"><?php echo $movimientosMes; ?></span>
        </div>
        <div class="stat-icon green">
            <i class="ph ph-arrows-clockwise"></i>
        </div>
    </div>
</div>

<!-- Tabla Historial -->
<div class="inventario-seccion" style="padding: 0;">
    <h2 style="padding: 20px; border-bottom: 1px solid var(--border-color); margin-bottom: 0;">Historial de Movimientos</h2>
    
    <div class="data-table-container" style="border: none; border-radius: 0; box-shadow: none;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Motivo</th>
                    <th>Proveedor</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($movimientos) > 0): ?>
                    <?php foreach ($movimientos as $m): ?>
                        <tr>
                            <td style="color: var(--text-muted);">
                                <?php echo date('d/m/Y', strtotime($m['fecha'])); ?>
                            </td>
                            <td style="font-weight: 600;">
                                <?php echo htmlspecialchars($m['nombre_producto']); ?>
                            </td>
                            <td>
                                <?php if ($m['tipo'] == 'Entrada'): ?>
                                    <span class="badge-tipo entrada">Entrada</span>
                                <?php else: ?>
                                    <span class="badge-tipo salida">Salida</span>
                                <?php endif; ?>
                            </td>
                            <td class="<?php echo $m['cantidad'] > 0 ? 'text-positivo' : 'text-negativo'; ?>">
                                <?php echo ($m['cantidad'] > 0 ? '+' : '') . $m['cantidad']; ?>
                            </td>
                            <td style="color: var(--text-muted);">
                                <?php echo htmlspecialchars($m['motivo']); ?>
                            </td>
                            <td style="color: var(--text-muted);">
                                <?php echo !empty($m['proveedor']) ? htmlspecialchars($m['proveedor']) : '-'; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">
                            No hay movimientos registrados.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'includes/layout_footer.php'; ?>
