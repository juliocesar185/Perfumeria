<?php
// productos.php
require 'includes/auth.php';
require 'config/database.php';

// Manejo de eliminación
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM productos WHERE id_producto = ?");
        $stmt->execute([$id]);
        $mensaje = "Producto eliminado correctamente.";
    } catch (PDOException $e) {
        $error = "Error al eliminar: " . $e->getMessage();
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Obtener productos
try {
    if ($search !== '') {
        $stmt = $pdo->prepare("SELECT * FROM productos WHERE nombre LIKE ? OR marca LIKE ? OR categoria LIKE ? ORDER BY id_producto DESC");
        $stmt->execute(["%$search%", "%$search%", "%$search%"]);
        $productos = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("SELECT * FROM productos ORDER BY id_producto DESC");
        $productos = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = "Error al cargar productos: " . $e->getMessage();
    $productos = [];
}

require 'includes/layout_header.php';
?>

<div class="page-top-bar" style="margin-bottom: 15px;">
    <h1 class="page-title" style="font-size: 18px; margin-top: 0;">Productos</h1>
</div>

<div class="toolbar">
    <form class="search-box" method="GET" action="productos.php">
        <i class="ph ph-magnifying-glass"></i>
        <input type="text" name="search" placeholder="Buscar por nombre, marca o categoría..." value="<?php echo htmlspecialchars($search); ?>">
    </form>
    <a href="producto_form.php" class="btn-primary">
        <i class="ph ph-plus"></i>
        Nuevo Producto
    </a>
</div>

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

<div class="data-table-container">
    <table class="data-table">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Marca</th>
                <th>Categoría</th>
                <th>Tamaño</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($productos) > 0): ?>
                <?php foreach ($productos as $p): ?>
                    <tr>
                        <td style="font-weight: 600;"><?php echo htmlspecialchars($p['nombre']); ?></td>
                        <td class="col-marca"><?php echo htmlspecialchars($p['marca']); ?></td>
                        
                        <?php 
                        $catClass = 'unisex';
                        if (strtolower($p['categoria']) == 'femenino') $catClass = 'femenino';
                        if (strtolower($p['categoria']) == 'masculino') $catClass = 'masculino';
                        ?>
                        <td>
                            <span class="badge-cat <?php echo $catClass; ?>">
                                <?php echo htmlspecialchars($p['categoria']); ?>
                            </span>
                        </td>
                        
                        <td style="color: var(--text-muted);"><?php echo htmlspecialchars($p['tamaño']); ?></td>
                        <td class="col-precio">$<?php echo number_format($p['precio'], 0); ?></td>
                        
                        <?php $stockClass = ($p['stock'] <= 5) ? 'text-stock-low' : 'text-stock-high'; ?>
                        <td class="<?php echo $stockClass; ?>"><?php echo htmlspecialchars($p['stock']); ?></td>
                        
                        <td class="actions">
                            <a href="producto_form.php?id=<?php echo $p['id_producto']; ?>" class="btn-action edit" title="Editar">
                                <i class="ph ph-note-pencil"></i>
                            </a>
                            <a href="?action=delete&id=<?php echo $p['id_producto']; ?>" class="btn-action delete" title="Eliminar" onclick="return confirm('¿Estás seguro de que deseas eliminar este producto?');">
                                <i class="ph ph-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 30px; color: var(--text-muted);">No hay productos registrados.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/layout_footer.php'; ?>
