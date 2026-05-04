<?php
// nueva_venta.php
require 'includes/auth.php';
require 'config/database.php';

$error = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['productos']) && count($_POST['productos']) > 0) {
    
    $id_cliente = empty($_POST['id_cliente']) ? null : (int)$_POST['id_cliente'];
    $usuario_id = $_SESSION['usuario_id'] ?? 1; // Assuming 1 if session is missing just in case
    
    $productos_post = $_POST['productos']; 
    $cantidades_post = $_POST['cantidades'];
    
    try {
        $pdo->beginTransaction();
        
        $totalVenta = 0;
        $detalles = [];
        
        // 1. Validar stock y recopilar datos
        for ($i = 0; $i < count($productos_post); $i++) {
            $id_p = (int)$productos_post[$i];
            $c_p = (int)$cantidades_post[$i];
            
            if ($id_p > 0 && $c_p > 0) {
                // Bloquear fila de producto pidiendo FOR UPDATE
                $stmt = $pdo->prepare("SELECT nombre, precio, stock FROM productos WHERE id_producto = ? FOR UPDATE");
                $stmt->execute([$id_p]);
                $producto_info = $stmt->fetch();
                
                if (!$producto_info) {
                    throw new Exception("El producto con ID $id_p no existe.");
                }
                
                if ($producto_info['stock'] < $c_p) {
                    throw new Exception("No se puede concretar la venta. El producto '{$producto_info['nombre']}' solo tiene {$producto_info['stock']} unidades disponibles.");
                }
                
                $subtotal = $producto_info['precio'] * $c_p;
                $totalVenta += $subtotal;
                
                $detalles[] = [
                    'id_producto' => $id_p,
                    'cantidad' => $c_p,
                    'subtotal' => $subtotal,
                    'precio_unidad' => $producto_info['precio'],
                    'stock_final' => $producto_info['stock'] - $c_p
                ];
            }
        }
        
        if (count($detalles) == 0) {
            throw new Exception("Debes incluir al menos un producto con cantidad válida.");
        }
        
        // 2. Insertar la venta
        $stmtVenta = $pdo->prepare("INSERT INTO ventas (total, id_cliente, id_usuario, fecha) VALUES (?, ?, ?, NOW())");
        $stmtVenta->execute([$totalVenta, $id_cliente, $usuario_id]);
        $id_venta = $pdo->lastInsertId();
        
        // 3. Procesar detalles
        foreach ($detalles as $det) {
            // Guardar detalle_venta
            $stmtDetalle = $pdo->prepare("INSERT INTO detalle_venta (id_venta, id_producto, cantidad, subtotal) VALUES (?, ?, ?, ?)");
            $stmtDetalle->execute([$id_venta, $det['id_producto'], $det['cantidad'], $det['subtotal']]);
            
            // Restar stock
            $stmtStock = $pdo->prepare("UPDATE productos SET stock = ? WHERE id_producto = ?");
            $stmtStock->execute([$det['stock_final'], $det['id_producto']]);
            
            // Guardar en movimientos_inventario
            $motivo_salida = "Venta #" . $id_venta;
            $stmtMovimiento = $pdo->prepare("INSERT INTO movimientos_inventario (id_producto, tipo, cantidad, motivo, fecha) VALUES (?, 'Salida', ?, ?, NOW())");
            // Guardamos la cantidad como negativa apegados a la logica del modulo
            $stmtMovimiento->execute([$det['id_producto'], -$det['cantidad'], $motivo_salida]);
        }
        
        $pdo->commit();
        header("Location: ventas.php?msg=Venta completada con éxito.");
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Cargar Clientes
try {
    $stmtC = $pdo->query("SELECT id_cliente, nombre FROM clientes ORDER BY nombre ASC");
    $clientes = $stmtC->fetchAll();
} catch (PDOException $e) {
    $clientes = [];
}

// Cargar Productos
try {
    $stmtP = $pdo->query("SELECT id_producto, nombre, precio, stock FROM productos ORDER BY nombre ASC");
    $productos = $stmtP->fetchAll();
} catch (PDOException $e) {
    $productos = [];
}

// Convertir arreglo php a formato js para usar el precio dinamicamente
$productos_json = json_encode($productos);

require 'includes/layout_header.php';
?>

<style>
.form-card.nueva-venta-modal { max-width: 650px; margin: 40px auto; padding: 0; }
.modal-header { padding: 20px 24px; border-bottom: 1px solid var(--border-color); }
.modal-header h2 { font-size: 18px; font-weight: 600; color: var(--text-dark); }
.modal-body { padding: 24px; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: var(--text-dark); }
.clean-input { width: 100%; background: var(--input-bg); border: 1px solid var(--border-color); padding: 12px 14px; border-radius: 8px; color: var(--text-dark); font-size: 15px; outline: none; appearance: none;}
.clean-input:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(168, 48, 255, 0.1); }
select.clean-input { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 14px center; padding-right: 40px; }

/* Product Rows styles */
.products-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; margin-top: 20px;}
.btn-text-purple { color: var(--primary-color); background: none; border: none; font-weight: 600; cursor: pointer; font-size: 14px; display:flex; align-items:center; gap: 4px;}
.btn-text-purple:hover { color: var(--primary-hover); }

.product-row { display: flex; gap: 15px; align-items: center; margin-bottom: 15px; }
.product-row .col-select { flex: 1; }
.product-row .col-qty { width: 90px; }
.product-row .col-action { width: 30px; display: flex; justify-content: center; }
.btn-remove-row { color: #ef4444; background: none; border: none; font-size: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; height: 100%;}
.btn-remove-row:hover { color: #dc2626; }

.total-section { display: flex; justify-content: space-between; align-items: center; font-size: 18px; font-weight: 700; margin-top: 30px; border-top: 1px solid var(--border-color); padding-top: 20px;}
.total-label { color: var(--text-dark); }
.total-amount { color: #059669; font-size: 24px;}

.modal-footer { display: flex; gap: 15px; margin-top: 30px; }
.modal-footer .btn-secondary, .modal-footer .btn-primary { flex: 1; text-align: center; border: 1px solid var(--border-color); font-weight: 600;}
.modal-footer .btn-secondary { background: white; color: var(--text-dark); }
.modal-footer .btn-secondary:hover { background: #f9fafb; }
.modal-footer .btn-primary { border-color: transparent; }
</style>

<div class="form-card nueva-venta-modal">
    <div class="modal-header">
        <h2>Nueva Venta</h2>
    </div>
    
    <div class="modal-body">
        <?php if ($error): ?>
            <div style="background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="nueva_venta.php" id="formNuevaVenta">
            <div class="form-group">
                <label>Cliente</label>
                <select name="id_cliente" class="clean-input">
                    <option value="">Cliente Anónimo</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?php echo $c['id_cliente']; ?>">
                            <?php echo htmlspecialchars($c['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="products-header">
                <label style="margin: 0;">Productos</label>
                <button type="button" class="btn-text-purple" id="btnAgregarProducto">
                    <i class="ph ph-plus"></i> Agregar producto
                </button>
            </div>
            
            <div id="productos-container">
                <!-- Fila inicial vacia -->
            </div>
            
            <div class="total-section">
                <span class="total-label">Total:</span>
                <span class="total-amount" id="totalAmmount">$0.00</span>
            </div>
            
            <div class="modal-footer">
                <a href="ventas.php" class="btn-secondary">Cancelar</a>
                <button type="submit" class="btn-primary">Completar Venta</button>
            </div>
        </form>
    </div>
</div>

<script>
// Lista de productos pre-cargada
const productosDB = <?php echo $productos_json; ?>;

// Configurar el entorno JS
const container = document.getElementById('productos-container');
const btnAgregar = document.getElementById('btnAgregarProducto');
const totalAmmountEl = document.getElementById('totalAmmount');
const formN = document.getElementById('formNuevaVenta');

function calcularTotal() {
    let total = 0;
    const selects = container.querySelectorAll('select[name="productos[]"]');
    const inputs = container.querySelectorAll('input[name="cantidades[]"]');
    
    for (let i = 0; i < selects.length; i++) {
        const prodId = selects[i].value;
        const qty = parseInt(inputs[i].value) || 0;
        
        if (prodId && qty > 0) {
            const productoObj = productosDB.find(p => p.id_producto == prodId);
            if (productoObj) {
                total += parseFloat(productoObj.precio) * qty;
            }
        }
    }
    
    totalAmmountEl.textContent = '$' + total.toFixed(2);
}

function crearFilaProducto() {
    const row = document.createElement('div');
    row.className = 'product-row';
    
    // Select column
    const colSelect = document.createElement('div');
    colSelect.className = 'col-select';
    
    const select = document.createElement('select');
    select.name = 'productos[]';
    select.className = 'clean-input';
    select.required = true;
    
    let defaultOpt = document.createElement('option');
    defaultOpt.value = "";
    defaultOpt.textContent = "Seleccionar producto";
    select.appendChild(defaultOpt);
    
    productosDB.forEach(p => {
        let opt = document.createElement('option');
        opt.value = p.id_producto;
        // Format: Chanel N°5 - $150 (Stock: 23)
        opt.textContent = `${p.nombre} - $${parseFloat(p.precio).toFixed(0)} (Stock: ${p.stock})`;
        // Deshabilitar si no hay stock
        if (p.stock <= 0) {
            opt.disabled = true;
            opt.textContent += ' [AGOTADO]';
        }
        select.appendChild(opt);
    });
    
    select.addEventListener('change', calcularTotal);
    colSelect.appendChild(select);
    
    // Qty column
    const colQty = document.createElement('div');
    colQty.className = 'col-qty';
    
    const inputQty = document.createElement('input');
    inputQty.type = 'number';
    inputQty.name = 'cantidades[]';
    inputQty.className = 'clean-input';
    inputQty.min = "1";
    inputQty.value = "1";
    inputQty.required = true;
    inputQty.addEventListener('input', calcularTotal);
    
    colQty.appendChild(inputQty);
    
    // Action column
    const colAction = document.createElement('div');
    colAction.className = 'col-action';
    
    const btnRemove = document.createElement('button');
    btnRemove.type = 'button';
    btnRemove.className = 'btn-remove-row';
    btnRemove.innerHTML = '×'; // X character as mockup
    btnRemove.onclick = function() {
        container.removeChild(row);
        calcularTotal();
    };
    
    colAction.appendChild(btnRemove);
    
    row.appendChild(colSelect);
    row.appendChild(colQty);
    row.appendChild(colAction);
    
    return row;
}

btnAgregar.addEventListener('click', () => {
    container.appendChild(crearFilaProducto());
});

// Inicializar la primera fila vacia
container.appendChild(crearFilaProducto());

// Validacion extra form submission
formN.addEventListener('submit', (e) => {
    const selects = container.querySelectorAll('select[name="productos[]"]');
    if(selects.length === 0) {
        e.preventDefault();
        alert("Agregue al menos un producto a la venta.");
    }
});
</script>

<?php require 'includes/layout_footer.php'; ?>
