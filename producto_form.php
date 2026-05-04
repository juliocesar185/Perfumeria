<?php
// producto_form.php
require 'includes/auth.php';
require 'config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$producto = [
    'nombre' => '',
    'marca' => '',
    'categoria' => 'Femenino',
    'tamaño' => '',
    'precio' => '0',
    'stock' => '0'
];
$accion = 'Nuevo Producto';

if ($id > 0) {
    $accion = 'Editar Producto';
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id_producto = ?");
    $stmt->execute([$id]);
    $result = $stmt->fetch();
    if ($result) {
        $producto = $result;
    } else {
        header("Location: productos.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $marca = trim($_POST['marca']);
    $categoria = trim($_POST['categoria']);
    $tamano = trim($_POST['tamano']);
    $precio = (float)$_POST['precio'];
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE productos SET nombre=?, marca=?, categoria=?, tamaño=?, precio=? WHERE id_producto=?");
            $stmt->execute([$nombre, $marca, $categoria, $tamano, $precio, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO productos (nombre, marca, categoria, tamaño, precio, stock) VALUES (?, ?, ?, ?, ?, 0)");
            $stmt->execute([$nombre, $marca, $categoria, $tamano, $precio]);
        }
        header("Location: productos.php?res=success");
        exit;
    } catch (PDOException $e) {
        $error = "Error al guardar el producto: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $accion; ?> | Perfumería Pro</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; margin: 0; padding: 0; }
        body { background-color: rgba(0, 0, 0, 0.4); display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .modal-card { background: white; border-radius: 12px; width: 100%; max-width: 440px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 20px 24px; border-bottom: 1px solid #e5e7eb; }
        .modal-header h2 { font-size: 18px; font-weight: 600; color: #111827; }
        .btn-close { background: none; border: none; font-size: 20px; color: #6b7280; cursor: pointer; text-decoration: none; }
        .modal-body { padding: 24px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 500; color: #111827; }
        .form-control { width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 10px 14px; font-size: 15px; outline: none; transition: 0.2s; background: #ffffff; color: #111827;}
        .form-control:focus { border-color: #a830ff; box-shadow: 0 0 0 3px rgba(168, 48, 255, 0.1); }
        select.form-control { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236b7280'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 14px center; background-size: 16px; }
        .btn-row { display: flex; gap: 12px; margin-top: 24px; }
        .btn-modal { flex: 1; padding: 12px; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; text-align: center; border: none; transition: 0.2s; text-decoration: none;}
        .btn-cancel { background: #ffffff; border: 1px solid #d1d5db; color: #374151; }
        .btn-cancel:hover { background: #f3f4f6; }
        .btn-save { background: #a830ff; color: #ffffff; }
        .btn-save:hover { background: #901be8; }
        .alert-error { background: #fef2f2; border: 1px solid #f87171; color: #dc2626; padding: 10px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; text-align: center;}
    </style>
</head>
<body>

    <div class="modal-card">
        <form method="POST" action="producto_form.php<?php echo $id > 0 ? '?id='.$id : ''; ?>">
            <div class="modal-header">
                <h2><?php echo $accion; ?></h2>
                <a href="productos.php" class="btn-close"><i class="ph ph-x"></i></a>
            </div>
            
            <div class="modal-body">
                <?php if (isset($error)): ?>
                    <div class="alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="nombre" class="form-control" required value="<?php echo htmlspecialchars($producto['nombre']); ?>">
                </div>

                <div class="form-group">
                    <label>Marca</label>
                    <input type="text" name="marca" class="form-control" required value="<?php echo htmlspecialchars($producto['marca']); ?>">
                </div>

                <div class="form-group">
                    <label>Categoría</label>
                    <select name="categoria" class="form-control" required>
                        <option value="Femenino" <?php echo $producto['categoria'] == 'Femenino' ? 'selected' : ''; ?>>Femenino</option>
                        <option value="Masculino" <?php echo $producto['categoria'] == 'Masculino' ? 'selected' : ''; ?>>Masculino</option>
                        <option value="Unisex" <?php echo $producto['categoria'] == 'Unisex' ? 'selected' : ''; ?>>Unisex</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Tamaño</label>
                    <input type="text" name="tamano" class="form-control" required value="<?php echo htmlspecialchars($producto['tamaño']); ?>">
                </div>

                <div class="form-group">
                    <label>Precio</label>
                    <input type="number" step="0.01" min="0" name="precio" class="form-control" required value="<?php echo htmlspecialchars($producto['precio']); ?>">
                </div>


                <div class="btn-row">
                    <a href="productos.php" class="btn-modal btn-cancel">Cancelar</a>
                    <button type="submit" class="btn-modal btn-save">Guardar</button>
                </div>
            </div>
        </form>
    </div>

</body>
</html>
