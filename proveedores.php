<?php
// proveedores.php
require 'includes/auth.php';
require_admin(); // Solo admins
require 'config/database.php';

// Asegurar que existan columnas contacto y email en la tabla proveedores
try {
    $checkContacto = $pdo->query("SHOW COLUMNS FROM proveedores LIKE 'contacto'")->fetch();
    if (!$checkContacto) {
        $pdo->exec("ALTER TABLE proveedores ADD COLUMN contacto VARCHAR(100) NULL, ADD COLUMN email VARCHAR(100) NULL");
    }
} catch (PDOException $e) {
    // Ignorar si falla la verificación
}

// Manejo de eliminación
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM proveedores WHERE id_proveedor = ?");
        $stmt->execute([$id]);
        $mensaje = "Proveedor eliminado correctamente.";
    } catch (PDOException $e) {
        $error = "Error al eliminar: (puede deberse a que tiene compras asociadas) " . $e->getMessage();
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Totales / KPIs estadísticos
$total_proveedores = 0;
$pedidos_activos = 0;
$proveedor_principal = "N/A";

try {
    $total_proveedores = $pdo->query("SELECT COUNT(*) FROM proveedores")->fetchColumn();
    
    // Asumimos todos en compras como pedidos activos
    $pedidos_activos = $pdo->query("SELECT COUNT(*) FROM compras")->fetchColumn();
    
    // Proveedor con más pedidos
    $stmtPrin = $pdo->query("SELECT p.nombre, COUNT(c.id_compra) as total_pedidos FROM proveedores p JOIN compras c ON p.id_proveedor = c.id_proveedor GROUP BY p.id_proveedor ORDER BY total_pedidos DESC LIMIT 1");
    $pp = $stmtPrin->fetch();
    if ($pp) {
        $proveedor_principal = $pp['nombre'];
    }
} catch (PDOException $e) {
    // Ignorar si hay algun error de base de datos en KPIs
}

// Obtener lista
try {
    $query = "SELECT p.*, (SELECT COUNT(*) FROM compras c WHERE c.id_proveedor = p.id_proveedor) as pedidos FROM proveedores p";
    $params = [];
    
    if ($search !== '') {
        $query .= " WHERE p.nombre LIKE ? OR p.contacto LIKE ? OR p.email LIKE ?";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    
    $query .= " ORDER BY p.id_proveedor DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $proveedores = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error al cargar proveedores: " . $e->getMessage();
    $proveedores = [];
}

require 'includes/layout_header.php';
?>

<div class="page-top-bar" style="margin-bottom: 20px;">
    <h1 class="page-title" style="font-size: 18px; margin-top: 0; color: #111827; font-weight: 600;">Proveedores</h1>
</div>

<div style="display: flex; gap: 16px; margin-bottom: 24px; flex-wrap: wrap;">
    <form method="GET" action="proveedores.php" style="flex: 1; min-width: 300px; display: flex; align-items: center; background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 0 12px; height: 44px;">
        <i class="ph ph-magnifying-glass" style="color: #9ca3af; font-size: 20px;"></i>
        <input type="text" name="search" placeholder="Buscar proveedores..." value="<?php echo htmlspecialchars($search); ?>" style="border: none; outline: none; padding: 0 12px; width: 100%; font-size: 14px; background: transparent;">
    </form>
    
    <a href="proveedor_form.php" style="background: #a830ff; color: white; display: inline-flex; align-items: center; gap: 8px; padding: 0 20px; border-radius: 8px; font-weight: 600; font-size: 14px; text-decoration: none; height: 44px; transition: 0.2s;">
        <i class="ph ph-plus" style="font-size: 18px;"></i> Nuevo Proveedor
    </a>
</div>

<!-- Tarjetas Estadísticas -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 24px;">
    <div style="background: white; padding: 24px; border-radius: 12px; border: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <span style="display: block; color: #6b7280; font-size: 14px; margin-bottom: 8px;">Total Proveedores</span>
            <span style="display: block; font-size: 24px; font-weight: 700; color: #111827;"><?php echo $total_proveedores; ?></span>
        </div>
        <div style="background: #3b82f6; color: white; width: 56px; height: 56px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 28px;">
            <i class="ph ph-truck"></i>
        </div>
    </div>
    
    <div style="background: white; padding: 24px; border-radius: 12px; border: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <span style="display: block; color: #6b7280; font-size: 14px; margin-bottom: 8px;">Pedidos Activos</span>
            <span style="display: block; font-size: 24px; font-weight: 700; color: #111827;"><?php echo $pedidos_activos; ?></span>
        </div>
        <div style="background: #10b981; color: white; width: 56px; height: 56px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 28px;">
            <i class="ph ph-truck"></i>
        </div>
    </div>
    
    <div style="background: white; padding: 24px; border-radius: 12px; border: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div>
            <span style="display: block; color: #6b7280; font-size: 14px; margin-bottom: 4px;">Proveedor Principal</span>
            <span style="display: block; font-size: 15px; font-weight: 600; color: #111827;"><?php echo htmlspecialchars($proveedor_principal); ?></span>
        </div>
        <div style="background: #a830ff; color: white; width: 56px; height: 56px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 28px;">
            <i class="ph ph-truck"></i>
        </div>
    </div>
</div>

<?php if (isset($_GET['res']) && $_GET['res'] == 'success'): ?>
    <div style="background: #ecfdf5; color: #059669; border: 1px solid #10b981; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
        Proveedor guardado correctamente.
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

<!-- Tabla de Proveedores -->
<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <h2 style="padding: 24px; margin: 0; font-size: 18px; font-weight: 600; color: #111827; border-bottom: 1px solid #e5e7eb;">Lista de Proveedores</h2>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Nombre</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Contacto</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Email</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Teléfono</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Pedidos</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($proveedores) > 0): ?>
                    <?php foreach ($proveedores as $p): ?>
                        <tr style="border-bottom: 1px solid #e5e7eb; background: white; transition: 0.1s;">
                            <td style="padding: 16px 24px; font-weight: 600; color: #111827; font-size: 14px;"><?php echo htmlspecialchars($p['nombre']); ?></td>
                            <td style="padding: 16px 24px; color: #6b7280; font-size: 14px;"><?php echo htmlspecialchars($p['contacto'] ?? 'N/A'); ?></td>
                            <td style="padding: 16px 24px; color: #6b7280; font-size: 14px;"><?php echo htmlspecialchars($p['email'] ?? 'N/A'); ?></td>
                            <td style="padding: 16px 24px; color: #6b7280; font-size: 14px;"><?php echo htmlspecialchars($p['telefono'] ?? 'N/A'); ?></td>
                            
                            <!-- Columna Pedidos (Badge azul claro) -->
                            <td style="padding: 16px 24px;">
                                <span style="background: #eff6ff; color: #3b82f6; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500; white-space: nowrap;">
                                    <?php echo (int)($p['pedidos'] ?? 0); ?> pedidos
                                </span>
                            </td>
                            
                            <td style="padding: 16px 24px; display: flex; gap: 12px; align-items: center;">
                                <a href="proveedor_form.php?id=<?php echo $p['id_proveedor']; ?>" style="color: #3b82f6; text-decoration: none; transition: 0.2s;" title="Editar">
                                    <i class="ph ph-note-pencil" style="font-size: 20px;"></i>
                                </a>
                                <a href="proveedores.php?action=delete&id=<?php echo $p['id_proveedor']; ?>" onclick="return confirm('¿Eliminar este proveedor?');" style="color: #ef4444; text-decoration: none; transition: 0.2s;" title="Eliminar">
                                    <i class="ph ph-trash" style="font-size: 20px;"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: #6b7280;">No hay proveedores registrados.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'includes/layout_footer.php'; ?>
