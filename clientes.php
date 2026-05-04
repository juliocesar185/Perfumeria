<?php
// clientes.php
require 'includes/auth.php';
require 'config/database.php';

// Manejo de eliminación
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id_cliente = ?");
        $stmt->execute([$id]);
        $mensaje = "Cliente eliminado correctamente.";
    } catch (PDOException $e) {
        $error = "Error al eliminar: " . $e->getMessage();
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Obtener clientes y sus compras/puntos
try {
    $query = "
        SELECT 
            c.*, 
            COALESCE(SUM(v.total), 0) AS total_compras
        FROM clientes c
        LEFT JOIN ventas v ON c.id_cliente = v.id_cliente
    ";
    
    $params = [];
    if ($search !== '') {
        $query .= " WHERE c.nombre LIKE ? OR c.email LIKE ? OR c.telefono LIKE ?";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    
    $query .= " GROUP BY c.id_cliente ORDER BY c.id_cliente DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $clientes = $stmt->fetchAll();
    
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'ventas') !== false) {
        // En caso de que no haya ventas relacionadas aún o falle por estructura, cargamos clientes sin join complejo para fallback
        try {
            $stmt = $pdo->prepare("SELECT c.*, 0 AS total_compras FROM clientes c");
            if ($search !== '') {
                $stmt = $pdo->prepare("SELECT c.*, 0 AS total_compras FROM clientes c WHERE c.nombre LIKE ? OR c.email LIKE ? OR c.telefono LIKE ?");
                $stmt->execute(["%$search%", "%$search%", "%$search%"]);
            } else {
                $stmt->execute();
            }
            $clientes = $stmt->fetchAll();
        } catch (PDOException $e2) {
             $error = "Error al cargar clientes: " . $e2->getMessage();
             $clientes = [];
        }
    } else {
        $error = "Error al cargar clientes: " . $e->getMessage();
        $clientes = [];
    }
}

// Calcular totales
$total_clientes = count($clientes);
$puntos_totales = 0;
$ventas_totales = 0;

foreach ($clientes as &$c) {
    $c['puntos'] = floor($c['total_compras'] / 3); // 1 punto cada 3 dólares
    $puntos_totales += $c['puntos'];
    $ventas_totales += $c['total_compras'];
    
    // Asignar nivel
    if ($c['puntos'] >= 300) {
        $c['nivel'] = 'Oro';
        $c['nivel_bg'] = '#fef3c7';
        $c['nivel_color'] = '#b45309';
    } elseif ($c['puntos'] >= 150) {
        $c['nivel'] = 'Plata';
        $c['nivel_bg'] = '#f3f4f6';
        $c['nivel_color'] = '#374151';
    } else {
        $c['nivel'] = 'Bronce';
        $c['nivel_bg'] = '#ffedd5';
        $c['nivel_color'] = '#9a3412';
    }
}
unset($c);

require 'includes/layout_header.php';
?>

<div class="page-top-bar" style="margin-bottom: 20px;">
    <h1 class="page-title" style="font-size: 18px; margin-top: 0; color: #111827; font-weight: 600;">Clientes</h1>
</div>

<div style="display: flex; gap: 16px; margin-bottom: 24px; flex-wrap: wrap;">
    <form method="GET" action="clientes.php" style="flex: 1; min-width: 300px; display: flex; align-items: center; background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 0 12px; height: 44px;">
        <i class="ph ph-magnifying-glass" style="color: #9ca3af; font-size: 20px;"></i>
        <input type="text" name="search" placeholder="Buscar clientes..." value="<?php echo htmlspecialchars($search); ?>" style="border: none; outline: none; padding: 0 12px; width: 100%; font-size: 14px; background: transparent;">
    </form>
    
    <a href="cliente_form.php" style="background: #a830ff; color: white; display: inline-flex; align-items: center; gap: 8px; padding: 0 20px; border-radius: 8px; font-weight: 600; font-size: 14px; text-decoration: none; height: 44px; transition: 0.2s;">
        <i class="ph ph-plus" style="font-size: 18px;"></i> Nuevo Cliente
    </a>
</div>

<!-- Tarjetas Estadísticas -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 24px;">
    <div style="background: white; padding: 24px; border-radius: 12px; border: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <span style="display: block; color: #6b7280; font-size: 14px; margin-bottom: 8px;">Total Clientes</span>
            <span style="display: block; font-size: 24px; font-weight: 700; color: #111827;"><?php echo $total_clientes; ?></span>
        </div>
        <div style="background: #a830ff; color: white; width: 56px; height: 56px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 28px;">
            <i class="ph ph-medal"></i>
        </div>
    </div>
    
    <div style="background: white; padding: 24px; border-radius: 12px; border: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <span style="display: block; color: #6b7280; font-size: 14px; margin-bottom: 8px;">Puntos Totales</span>
            <span style="display: block; font-size: 24px; font-weight: 700; color: #111827;"><?php echo $puntos_totales; ?></span>
        </div>
        <div style="background: #fbbf24; color: white; width: 56px; height: 56px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 28px;">
            <i class="ph ph-medal"></i>
        </div>
    </div>
    
    <div style="background: white; padding: 24px; border-radius: 12px; border: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <span style="display: block; color: #6b7280; font-size: 14px; margin-bottom: 8px;">Compras Totales</span>
            <span style="display: block; font-size: 24px; font-weight: 700; color: #111827;">$<?php echo number_format($ventas_totales, 2); ?></span>
        </div>
        <div style="background: #10b981; color: white; width: 56px; height: 56px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 28px;">
            <i class="ph ph-shopping-bag"></i>
        </div>
    </div>
</div>

<?php if (isset($_GET['res']) && $_GET['res'] == 'success'): ?>
    <div style="background: #ecfdf5; color: #059669; border: 1px solid #10b981; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
        Cliente guardado correctamente.
    </div>
<?php endif; ?>

<?php if (isset($mensaje)): ?>
    <div style="background: #ecfdf5; color: #059669; border: 1px solid #10b981; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
        <?php echo mb_convert_encoding($mensaje, 'UTF-8', 'ISO-8859-1'); ?>
    </div>
<?php endif; ?>
<?php if (isset($error)): ?>
    <div style="background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
        <?php echo mb_convert_encoding($error, 'UTF-8', 'ISO-8859-1'); ?>
    </div>
<?php endif; ?>

<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <h2 style="padding: 24px; margin: 0; font-size: 18px; font-weight: 600; color: #111827; border-bottom: 1px solid #e5e7eb;">Lista de Clientes</h2>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Nombre</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Email</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Teléfono</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Puntos</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Total Compras</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Nivel</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($clientes) > 0): ?>
                    <?php foreach ($clientes as $c): ?>
                        <tr style="border-bottom: 1px solid #e5e7eb; background: white; transition: 0.1s;">
                            <td style="padding: 16px 24px; font-weight: 500; color: #111827; font-size: 14px;"><?php echo htmlspecialchars($c['nombre']); ?></td>
                            <td style="padding: 16px 24px; color: #6b7280; font-size: 14px;"><?php echo htmlspecialchars($c['email']); ?></td>
                            <td style="padding: 16px 24px; color: #6b7280; font-size: 14px;"><?php echo htmlspecialchars($c['telefono']); ?></td>
                            <td style="padding: 16px 24px; font-weight: 600; color: #111827; font-size: 14px;">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <i class="ph ph-medal" style="color: #a830ff; font-size: 16px;"></i>
                                    <?php echo $c['puntos']; ?>
                                </div>
                            </td>
                            <td style="padding: 16px 24px; color: #10b981; font-weight: 500; font-size: 14px;">$<?php echo number_format($c['total_compras'], 2); ?></td>
                            <td style="padding: 16px 24px;">
                                <span style="background: <?php echo $c['nivel_bg']; ?>; color: <?php echo $c['nivel_color']; ?>; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500; white-space: nowrap;">
                                    <?php echo htmlspecialchars($c['nivel']); ?>
                                </span>
                            </td>
                            <td style="padding: 16px 24px;">
                                <a href="cliente_form.php?id=<?php echo $c['id_cliente']; ?>" style="color: #3b82f6; text-decoration: none; display: inline-flex; justify-content: center; align-items: center; width: 32px; height: 32px; border-radius: 6px; transition: 0.2s;" title="Editar">
                                    <i class="ph ph-note-pencil" style="font-size: 20px;"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 40px; color: #6b7280;">No hay clientes registrados o que coincidan con la búsqueda.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'includes/layout_footer.php'; ?>
