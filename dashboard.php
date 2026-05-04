<?php
// dashboard.php
require 'includes/auth.php';
require_admin(); // Solo admins
require 'config/database.php';

// 1. KPIs
$total_productos = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();

// Handle null total ventas
$stmt = $pdo->query("SELECT SUM(total) FROM ventas");
$ventas_totales = $stmt->fetchColumn() ?: 0;

$total_clientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$bajo_stock = $pdo->query("SELECT COUNT(*) FROM productos WHERE stock < 10")->fetchColumn();

// 2. Ventas de la Semana (Chart 1)
$ventas_semana_labels = [];
$ventas_semana_data = [];

// Get last 7 days including today
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime("-$i days"));
    
    // Translate day name to Spanish
    $dias = ['Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mié', 'Thu' => 'Jue', 'Fri' => 'Vie', 'Sat' => 'Sáb', 'Sun' => 'Dom'];
    $ventas_semana_labels[] = $dias[$day_name];
    
    // Query total for this day
    $stmt = $pdo->prepare("SELECT SUM(total) FROM ventas WHERE DATE(fecha) = ?");
    $stmt->execute([$date]);
    $total_dia = $stmt->fetchColumn() ?: 0;
    
    $ventas_semana_data[] = (float)$total_dia;
}

// 3. Productos Más Vendidos (Chart 2)
$top_productos_labels = [];
$top_productos_data = [];
try {
    $stmt = $pdo->query("
        SELECT p.nombre, SUM(dv.cantidad) as total_vendido 
        FROM detalle_venta dv
        JOIN productos p ON dv.id_producto = p.id_producto
        GROUP BY dv.id_producto
        ORDER BY total_vendido DESC
        LIMIT 3
    ");
    $top_productos = $stmt->fetchAll();
    foreach ($top_productos as $tp) {
        $top_productos_labels[] = substr($tp['nombre'], 0, 15) . (strlen($tp['nombre']) > 15 ? '...' : '');
        $top_productos_data[] = (int)$tp['total_vendido'];
    }
} catch (Exception $e) {
    // Si no existe detalle_ventas o hay error
}

// 4. Productos con Bajo Stock (Table)
$stmt = $pdo->query("SELECT nombre, marca, stock FROM productos WHERE stock < 10 ORDER BY stock ASC LIMIT 5");
$productos_bajo_stock = $stmt->fetchAll();

require 'includes/layout_header.php';
?>

<div class="page-top-bar" style="margin-bottom: 20px;">
    <h1 class="page-title" style="font-size: 18px; margin-top: 0; color: #111827; font-weight: 600;">Dashboard</h1>
</div>

<!-- KPIs -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px;">
    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">Total Productos</div>
            <div style="font-size: 24px; font-weight: 700; color: #111827;"><?php echo $total_productos; ?></div>
        </div>
        <div style="background: #007bff; color: white; width: 48px; height: 48px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 24px;">
            <i class="ph ph-cube"></i>
        </div>
    </div>
    
    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">Ventas Totales</div>
            <div style="font-size: 24px; font-weight: 700; color: #111827;">$<?php echo number_format($ventas_totales, 2); ?></div>
        </div>
        <div style="background: #28a745; color: white; width: 48px; height: 48px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 24px;">
            <i class="ph ph-shopping-cart"></i>
        </div>
    </div>
    
    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">Clientes</div>
            <div style="font-size: 24px; font-weight: 700; color: #111827;"><?php echo $total_clientes; ?></div>
        </div>
        <div style="background: #a830ff; color: white; width: 48px; height: 48px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 24px;">
            <i class="ph ph-users"></i>
        </div>
    </div>
    
    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">Bajo Stock</div>
            <div style="font-size: 24px; font-weight: 700; color: #111827;"><?php echo $bajo_stock; ?></div>
        </div>
        <div style="background: #fd7e14; color: white; width: 48px; height: 48px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 24px;">
            <i class="ph ph-warning"></i>
        </div>
    </div>
</div>

<!-- Charts -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 24px; margin-bottom: 24px;">
    <!-- Ventas Semana Chart -->
    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <h3 style="margin: 0 0 20px 0; font-size: 16px; font-weight: 600; color: #111827;">Ventas de la Semana</h3>
        <div style="height: 250px; width: 100%;">
            <canvas id="ventasSemanaChart"></canvas>
        </div>
    </div>
    
    <!-- Top Productos Chart -->
    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <h3 style="margin: 0 0 20px 0; font-size: 16px; font-weight: 600; color: #111827;">Productos Más Vendidos</h3>
        <div style="height: 250px; width: 100%;">
            <canvas id="topProductosChart"></canvas>
        </div>
    </div>
</div>

<!-- Table -->
<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 24px;">
    <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: #111827;">Productos con Bajo Stock</h3>
        <span style="font-size: 13px; color: #6b7280;">&lt; 10 unidades</span>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid #e5e7eb; background: #fafafa;">
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827;">Producto</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827;">Marca</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827;">Stock</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827;">Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($productos_bajo_stock) > 0): ?>
                    <?php foreach ($productos_bajo_stock as $p): ?>
                        <tr style="border-bottom: 1px solid #e5e7eb;">
                            <td style="padding: 16px 24px; color: #374151; font-size: 14px; font-weight: 500;"><?php echo htmlspecialchars($p['nombre']); ?></td>
                            <td style="padding: 16px 24px; color: #6b7280; font-size: 14px;"><?php echo htmlspecialchars($p['marca']); ?></td>
                            <td style="padding: 16px 24px; color: #111827; font-size: 14px; font-weight: 600;"><?php echo $p['stock']; ?> unidades</td>
                            <td style="padding: 16px 24px;">
                                <span style="background: #fff7ed; color: #c2410c; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500;">Bajo</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="padding: 24px; text-align: center; color: #6b7280; font-size: 14px;">Todos los productos tienen un stock adecuado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ventas Semana Chart
    var ctxVentas = document.getElementById('ventasSemanaChart').getContext('2d');
    var ventasSemanaChart = new Chart(ctxVentas, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($ventas_semana_labels); ?>,
            datasets: [{
                label: 'Ventas ($)',
                data: <?php echo json_encode($ventas_semana_data); ?>,
                borderColor: '#a830ff',
                backgroundColor: 'rgba(168, 48, 255, 0.1)',
                borderWidth: 2,
                pointBackgroundColor: 'white',
                pointBorderColor: '#a830ff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#f3f4f6', drawBorder: false },
                    ticks: { color: '#6b7280', font: { size: 12 } }
                },
                x: {
                    grid: { display: false, drawBorder: false },
                    ticks: { color: '#6b7280', font: { size: 12 } }
                }
            }
        }
    });

    // Top Productos Chart
    var ctxTop = document.getElementById('topProductosChart').getContext('2d');
    var topProductosChart = new Chart(ctxTop, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($top_productos_labels); ?>,
            datasets: [{
                label: 'Unidades Vendidas',
                data: <?php echo json_encode($top_productos_data); ?>,
                backgroundColor: '#9333ea',
                borderRadius: 4,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#f3f4f6', drawBorder: false },
                    ticks: { color: '#6b7280', font: { size: 12 }, stepSize: 1 }
                },
                x: {
                    grid: { display: false, drawBorder: false },
                    ticks: { 
                        color: '#6b7280', 
                        font: { size: 12 },
                        maxRotation: 45,
                        minRotation: 45
                    }
                }
            }
        }
    });
});
</script>

<?php require 'includes/layout_footer.php'; ?>
