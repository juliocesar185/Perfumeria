<?php
// registrar_movimiento.php
require 'includes/auth.php';
require_admin(); // Solo admins
require 'config/database.php';

$error = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_producto = (int)$_POST['id_producto'];
    $tipo = $_POST['tipo'];
    $cantidad = (int)$_POST['cantidad'];
    $motivo = trim($_POST['motivo']);
    $proveedor = trim($_POST['proveedor']);

    // Validaciones basicas
    if (empty($id_producto) || empty($tipo) || empty($cantidad) || empty($motivo)) {
        $error = "Por favor, complete todos los campos obligatorios.";
    } elseif ($cantidad <= 0) {
        $error = "La cantidad debe ser mayor a 0.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Obtener stock actual
            $stmt = $pdo->prepare("SELECT stock FROM productos WHERE id_producto = ? FOR UPDATE");
            $stmt->execute([$id_producto]);
            $producto = $stmt->fetch();

            if (!$producto) {
                throw new Exception("El producto no existe.");
            }

            $nuevo_stock = $producto['stock'];
            if ($tipo == 'Entrada') {
                $nuevo_stock += $cantidad;
                $cantidad_guardar = $cantidad;
            } else {
                // Validación para no tener stock negativo si es salida
                if ($producto['stock'] < $cantidad) {
                    throw new Exception("Stock insuficiente para realizar esta salida. Stock actual: " . $producto['stock']);
                }
                $nuevo_stock -= $cantidad;
                $cantidad_guardar = -$cantidad; // Guardamos negativo para movimientos_inventario
            }

            // 2. Insertar movimiento
            $stmt = $pdo->prepare("INSERT INTO movimientos_inventario (id_producto, tipo, cantidad, motivo, proveedor) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id_producto, $tipo, $cantidad_guardar, $motivo, $proveedor]);

            // 3. Actualizar stock del producto
            $stmt = $pdo->prepare("UPDATE productos SET stock = ? WHERE id_producto = ?");
            $stmt->execute([$nuevo_stock, $id_producto]);

            $pdo->commit();
            $mensaje = "Movimiento registrado exitosamente. El inventario ha sido actualizado.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error al registrar movimiento: " . $e->getMessage();
        }
    }
}

// Obtener lista de productos para el select
try {
    $stmt = $pdo->query("SELECT id_producto, nombre, stock FROM productos ORDER BY nombre ASC");
    $productos = $stmt->fetchAll();
} catch (PDOException $e) {
    $productos = [];
}

// Obtener lista de proveedores
try {
    $stmt = $pdo->query("SELECT nombre FROM proveedores ORDER BY nombre ASC");
    $proveedores = $stmt->fetchAll();
} catch (PDOException $e) {
    $proveedores = [];
}

require 'includes/layout_header.php';
?>

<style>
.form-card.inventario-modal {
    max-width: 500px;
    margin: 40px auto;
    padding: 0;
}
.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border-color);
}
.modal-header h2 {
    font-size: 18px;
    font-weight: 600;
    color: var(--text-dark);
}
.modal-body {
    padding: 24px;
}
.form-group {
    margin-bottom: 20px;
}
.form-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 14px;
    font-weight: 600;
    color: var(--text-dark);
}
.clean-input {
    width: 100%;
    background: var(--input-bg);
    border: 1px solid var(--border-color);
    padding: 12px 14px;
    border-radius: 8px;
    color: var(--text-dark);
    font-size: 15px;
    outline: none;
    appearance: none;
}
.clean-input:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(168, 48, 255, 0.1);
}
select.clean-input {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 40px;
}
.modal-footer {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}
.modal-footer .btn-secondary, .modal-footer .btn-primary {
    flex: 1;
    text-align: center;
    border: 1px solid var(--border-color);
    font-weight: 600;
}
.modal-footer .btn-secondary {
    background: white;
    color: var(--text-dark);
}
.modal-footer .btn-secondary:hover {
    background: #f9fafb;
}
.modal-footer .btn-primary {
    border-color: transparent;
}
</style>

<div class="form-card inventario-modal">
    <div class="modal-header">
        <h2>Registrar Movimiento de Inventario</h2>
    </div>
    
    <div class="modal-body">
        <?php if ($mensaje): ?>
            <div style="background: #ecfdf5; color: #059669; border: 1px solid #10b981; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div style="background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="registrar_movimiento.php">
            <div class="form-group">
                <label>Producto</label>
                <select name="id_producto" class="clean-input" required>
                    <option value="">Seleccionar producto</option>
                    <?php foreach ($productos as $p): ?>
                        <option value="<?php echo $p['id_producto']; ?>">
                            <?php echo htmlspecialchars($p['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Tipo de Movimiento</label>
                <select name="tipo" class="clean-input" required>
                    <option value="Entrada">Entrada</option>
                    <option value="Salida">Salida</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Cantidad</label>
                <input type="number" name="cantidad" class="clean-input" required min="1" placeholder="0">
            </div>
            
            <div class="form-group">
                <label>Motivo</label>
                <input type="text" name="motivo" class="clean-input" required placeholder="ej. Compra a proveedor, Venta, etc.">
            </div>
            
            <div class="form-group">
                <label>Proveedor (opcional)</label>
                <select name="proveedor" class="clean-input">
                    <option value="">Ninguno</option>
                    <?php foreach ($proveedores as $prov): ?>
                        <option value="<?php echo htmlspecialchars($prov['nombre']); ?>">
                            <?php echo htmlspecialchars($prov['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="modal-footer">
                <a href="inventario.php" class="btn-secondary">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>

<?php require 'includes/layout_footer.php'; ?>
