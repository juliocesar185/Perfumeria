<?php
// proveedor_form.php
require 'includes/auth.php';
require_admin(); // Solo admins
require 'config/database.php';

// Asegurar que existan columnas contacto y email en la tabla proveedores
try {
    $checkContacto = $pdo->query("SHOW COLUMNS FROM proveedores LIKE 'contacto'")->fetch();
    if (!$checkContacto) {
        $pdo->exec("ALTER TABLE proveedores ADD COLUMN contacto VARCHAR(100) NULL, ADD COLUMN email VARCHAR(100) NULL");
    }
} catch (PDOException $e) {}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$proveedor = [
    'nombre' => '',
    'contacto' => '',
    'email' => '',
    'telefono' => ''
];
$accion = 'Nuevo Proveedor';

if ($id > 0) {
    $accion = 'Editar Proveedor';
    $stmt = $pdo->prepare("SELECT * FROM proveedores WHERE id_proveedor = ?");
    $stmt->execute([$id]);
    $result = $stmt->fetch();
    if ($result) {
        $proveedor = $result;
    } else {
        header("Location: proveedores.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $contacto = trim($_POST['contacto']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE proveedores SET nombre=?, contacto=?, email=?, telefono=? WHERE id_proveedor=?");
            $stmt->execute([$nombre, $contacto, $email, $telefono, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO proveedores (nombre, contacto, email, telefono) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $contacto, $email, $telefono]);
        }
        header("Location: proveedores.php?res=success");
        exit;
    } catch (PDOException $e) {
        $error = "Error al guardar el proveedor: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $accion; ?> | Perfumería Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; margin: 0; padding: 0; }
        body { background-color: rgba(0, 0, 0, 0.4); display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .modal-card { background: white; border-radius: 12px; width: 100%; max-width: 440px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden; }
        .modal-header { padding: 24px; border-bottom: 1px solid #e5e7eb; }
        .modal-header h2 { font-size: 20px; font-weight: 600; color: #111827; }
        .modal-body { padding: 24px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500; color: #111827; }
        .form-control { width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 12px 16px; font-size: 15px; outline: none; transition: 0.2s; background: #ffffff; color: #111827;}
        .form-control:focus { border-color: #a830ff; box-shadow: 0 0 0 3px rgba(168, 48, 255, 0.1); }
        .btn-row { display: flex; gap: 16px; margin-top: 32px; }
        .btn-modal { flex: 1; padding: 14px; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; text-align: center; border: none; transition: 0.2s; text-decoration: none; display: inline-block;}
        .btn-cancel { background: #ffffff; border: 1px solid #d1d5db; color: #374151; }
        .btn-cancel:hover { background: #f9fafb; }
        .btn-save { background: #a830ff; color: #ffffff; }
        .btn-save:hover { background: #901be8; }
        .alert-error { background: #fef2f2; border: 1px solid #f87171; color: #dc2626; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; }
    </style>
</head>
<body>

    <div class="modal-card">
        <form method="POST" action="proveedor_form.php<?php echo $id > 0 ? '?id='.$id : ''; ?>">
            <div class="modal-header">
                <h2><?php echo $accion; ?></h2>
            </div>
            
            <div class="modal-body">
                <?php if (isset($error)): ?>
                    <div class="alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Nombre de la Empresa</label>
                    <input type="text" name="nombre" class="form-control" required value="<?php echo htmlspecialchars($proveedor['nombre']); ?>">
                </div>

                <div class="form-group">
                    <label>Persona de Contacto</label>
                    <input type="text" name="contacto" class="form-control" value="<?php echo htmlspecialchars($proveedor['contacto']); ?>">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($proveedor['email']); ?>">
                </div>

                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="text" name="telefono" class="form-control" value="<?php echo htmlspecialchars($proveedor['telefono']); ?>">
                </div>

                <div class="btn-row">
                    <a href="proveedores.php" class="btn-modal btn-cancel">Cancelar</a>
                    <button type="submit" class="btn-modal btn-save">Guardar</button>
                </div>
            </div>
        </form>
    </div>

</body>
</html>
