<?php
// usuarios.php
require 'includes/auth.php';
require_admin(); // Solo admins
require 'config/database.php';

$mensaje = '';
$error = '';

// Handle Create User
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'create') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $rol = $_POST['rol'];

    if (empty($nombre) || empty($email) || empty($password)) {
        $error = "Todos los campos son obligatorios.";
    } else {
        try {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, contraseña, rol, estado) VALUES (?, ?, ?, ?, 'Activo')");
            $stmt->execute([$nombre, $email, $hashed_password, $rol]);
            $mensaje = "Usuario creado exitosamente.";
            registrar_actividad($pdo, "Creó un nuevo usuario: " . $nombre);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                $error = "El email ya está registrado.";
            } else {
                $error = "Error al crear usuario: " . $e->getMessage();
            }
        }
    }
}

// Fetch stats
$total_usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$total_admins = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'")->fetchColumn();
$total_vendedores = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'vendedor'")->fetchColumn();

// Fetch users
$stmt = $pdo->query("SELECT * FROM usuarios ORDER BY id_usuario DESC");
$usuarios = $stmt->fetchAll();

// Fetch activities
try {
    $stmt = $pdo->query("
        SELECT a.*, u.nombre as nombre_usuario 
        FROM actividad_sistema a 
        JOIN usuarios u ON a.usuario_id = u.id_usuario 
        ORDER BY a.fecha DESC LIMIT 10
    ");
    $actividades = $stmt->fetchAll();
} catch (PDOException $e) {
    $actividades = [];
}

require 'includes/layout_header.php';
?>

<div class="page-top-bar" style="margin-bottom: 20px;">
    <h1 class="page-title" style="font-size: 18px; margin-top: 0; color: #111827; font-weight: 600;">Usuarios</h1>
</div>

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

<div style="background: white; border-radius: 12px; padding: 24px; margin-bottom: 24px;">
    <h2 style="font-size: 16px; margin: 0 0 16px 0; font-weight: 500;">Gestión de Usuarios y Seguridad</h2>
    
    <!-- Banner Sesion Actual -->
    <div style="background: linear-gradient(135deg, #a830ff 0%, #ff2b85 100%); border-radius: 12px; padding: 24px; display: flex; align-items: center; gap: 20px; color: white; margin-bottom: 24px;">
        <div style="width: 64px; height: 64px; background: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 24px; color: #a830ff; font-weight: bold;">
            <?php echo strtoupper(substr($_SESSION['usuario_nombre'], 0, 1)); ?>
        </div>
        <div>
            <div style="font-size: 16px; font-weight: 600; margin-bottom: 4px;">Sesión Actual</div>
            <div style="font-size: 18px; font-weight: 700; margin-bottom: 2px;"><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></div>
            <div style="font-size: 14px; opacity: 0.9;"><?php echo htmlspecialchars($_SESSION['usuario_email']); ?></div>
            <div style="display: inline-block; background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 999px; font-size: 12px; margin-top: 8px;">
                <?php echo ucfirst($_SESSION['usuario_rol']); ?>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
        <div style="border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">Total Usuarios</div>
                <div style="font-size: 24px; font-weight: 700;"><?php echo $total_usuarios; ?></div>
            </div>
            <div style="background: #a830ff; color: white; width: 48px; height: 48px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 24px;">
                <i class="ph ph-user-plus"></i>
            </div>
        </div>
        
        <div style="border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">Administradores</div>
                <div style="font-size: 24px; font-weight: 700;"><?php echo $total_admins; ?></div>
            </div>
            <div style="background: #0ea5e9; color: white; width: 48px; height: 48px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 24px;">
                <i class="ph ph-shield-check"></i>
            </div>
        </div>
        
        <div style="border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">Vendedores</div>
                <div style="font-size: 24px; font-weight: 700;"><?php echo $total_vendedores; ?></div>
            </div>
            <div style="background: #10b981; color: white; width: 48px; height: 48px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 24px;">
                <i class="ph ph-users"></i>
            </div>
        </div>
    </div>
</div>

<!-- Usuarios Table -->
<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 24px; overflow: hidden;">
    <div style="padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e7eb;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">Usuarios del Sistema</h3>
        <button onclick="document.getElementById('modalUser').style.display='flex'" style="background: #a830ff; color: white; border: none; padding: 10px 16px; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
            <i class="ph ph-user-plus"></i> Nuevo Usuario
        </button>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Nombre</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Email</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Rol</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Permisos</th>
                    <th style="padding: 16px 24px; font-size: 14px; font-weight: 600; color: #111827; background: #fafafa;">Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr style="border-bottom: 1px solid #e5e7eb; background: white;">
                        <td style="padding: 16px 24px; font-weight: 600; color: #111827; font-size: 14px;"><?php echo htmlspecialchars($u['nombre']); ?></td>
                        <td style="padding: 16px 24px; color: #6b7280; font-size: 14px;"><?php echo htmlspecialchars($u['email']); ?></td>
                        <td style="padding: 16px 24px;">
                            <?php if ($u['rol'] == 'admin'): ?>
                                <span style="background: #f3e8ff; color: #a830ff; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500;">Administrador</span>
                            <?php else: ?>
                                <span style="background: #e0f2fe; color: #0284c7; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500;">Vendedor</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 16px 24px; color: #6b7280; font-size: 13px;">
                            <?php echo $u['rol'] == 'admin' ? 'Todos los permisos' : 'Ventas, Clientes, Productos'; ?>
                        </td>
                        <td style="padding: 16px 24px;">
                            <?php $estado = $u['estado'] ?? 'Activo'; ?>
                            <?php if ($estado == 'Activo'): ?>
                                <span style="background: #dcfce7; color: #16a34a; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500;">Activo</span>
                            <?php else: ?>
                                <span style="background: #fef2f2; color: #ef4444; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500;">Inactivo</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Permisos Matriz & Actividad -->
<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 24px; overflow: hidden;">
    <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">Matriz de Permisos por Rol</h3>
    </div>
    <div style="padding: 24px; overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: center;">
            <thead>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <th style="padding: 16px; text-align: left; color: #111827; font-weight: 600;">Módulo</th>
                    <th style="padding: 16px; color: #111827; font-weight: 600;">Administrador</th>
                    <th style="padding: 16px; color: #111827; font-weight: 600;">Vendedor</th>
                    <th style="padding: 16px; color: #111827; font-weight: 600;">Cliente</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $modulos = [
                    ['nombre' => 'Productos', 'admin' => true, 'vendedor' => true],
                    ['nombre' => 'Inventario', 'admin' => true, 'vendedor' => false],
                    ['nombre' => 'Ventas', 'admin' => true, 'vendedor' => true],
                    ['nombre' => 'Clientes', 'admin' => true, 'vendedor' => true],
                    ['nombre' => 'Proveedores', 'admin' => true, 'vendedor' => false],
                    ['nombre' => 'Reportes', 'admin' => true, 'vendedor' => false],
                    ['nombre' => 'Usuarios', 'admin' => true, 'vendedor' => false],
                ];
                foreach ($modulos as $mod): 
                ?>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 16px; text-align: left; font-weight: 500;"><?php echo $mod['nombre']; ?></td>
                    <td style="padding: 16px; color: #10b981;">✓</td>
                    <td style="padding: 16px; <?php echo $mod['vendedor'] ? 'color: #10b981;' : 'color: #ef4444;'; ?>">
                        <?php echo $mod['vendedor'] ? '✓' : 'X'; ?>
                    </td>
                    <td style="padding: 16px; color: #ef4444;">X</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 24px; overflow: hidden;">
    <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-activity" style="color: #a830ff; font-size: 20px;"></i>
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">Registro de Actividad del Sistema</h3>
    </div>
    <div style="padding: 0;">
        <?php if (count($actividades) > 0): ?>
            <?php foreach ($actividades as $act): ?>
                <div style="padding: 16px 24px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 8px; height: 8px; border-radius: 50%; background: #a830ff; margin-top: 6px;"></div>
                    <div>
                        <div style="font-size: 14px; color: #374151;">
                            <strong><?php echo htmlspecialchars($act['nombre_usuario']); ?></strong> <?php echo htmlspecialchars($act['descripcion']); ?>
                        </div>
                        <div style="font-size: 12px; color: #9ca3af; margin-top: 4px;">
                            <?php echo date('d M Y, H:i', strtotime($act['fecha'])); ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="padding: 24px; text-align: center; color: #6b7280;">No hay actividad reciente.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Create User -->
<div id="modalUser" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: white; width: 100%; max-width: 450px; border-radius: 16px; padding: 32px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative;">
        <button onclick="document.getElementById('modalUser').style.display='none'" style="position: absolute; top: 20px; right: 20px; background: none; border: none; font-size: 20px; cursor: pointer; color: #6b7280;">
            <i class="ph ph-x"></i>
        </button>
        
        <h2 style="margin: 0 0 8px 0; font-size: 20px; color: #111827; font-weight: 600;">Crear Nuevo Usuario</h2>
        <p style="margin: 0 0 24px 0; color: #6b7280; font-size: 14px;">Completa la información del nuevo usuario del sistema</p>
        
        <form method="POST" action="usuarios.php">
            <input type="hidden" name="action" value="create">
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 14px; font-weight: 500; color: #111827; margin-bottom: 8px;">Nombre Completo</label>
                <input type="text" name="nombre" placeholder="Ej: Juan Pérez" required style="width: 100%; padding: 12px 16px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='#a830ff'" onblur="this.style.borderColor='#e5e7eb'">
            </div>
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 14px; font-weight: 500; color: #111827; margin-bottom: 8px;">Email</label>
                <input type="email" name="email" placeholder="usuario@perfumeria.com" required style="width: 100%; padding: 12px 16px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='#a830ff'" onblur="this.style.borderColor='#e5e7eb'">
            </div>
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 14px; font-weight: 500; color: #111827; margin-bottom: 8px;">Contraseña</label>
                <input type="password" name="password" placeholder="••••••••" required style="width: 100%; padding: 12px 16px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='#a830ff'" onblur="this.style.borderColor='#e5e7eb'">
            </div>
            
            <div style="margin-bottom: 24px;">
                <label style="display: block; font-size: 14px; font-weight: 500; color: #111827; margin-bottom: 8px;">Rol</label>
                <select name="rol" required style="width: 100%; padding: 12px 16px; border: 2px solid #a830ff; border-radius: 8px; font-size: 14px; outline: none; appearance: none; background: url('data:image/svg+xml;utf8,<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"%23a830ff\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><polyline points=\"6 9 12 15 18 9\"></polyline></svg>') no-repeat right 16px center; background-color: white;">
                    <option value="vendedor">Vendedor</option>
                    <option value="admin">Administrador</option>
                </select>
                <div style="font-size: 12px; color: #6b7280; margin-top: 8px;">Acceso a ventas, productos, clientes e inventario</div>
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 32px;">
                <button type="button" onclick="document.getElementById('modalUser').style.display='none'" style="padding: 12px 24px; border: 1px solid #e5e7eb; background: white; border-radius: 8px; font-weight: 600; font-size: 14px; color: #374151; cursor: pointer;">Cancelar</button>
                <button type="submit" style="padding: 12px 24px; border: none; background: #a830ff; border-radius: 8px; font-weight: 600; font-size: 14px; color: white; cursor: pointer;">Crear Usuario</button>
            </div>
        </form>
    </div>
</div>

<script>
// Close modal when clicking outside
window.onclick = function(event) {
    var modal = document.getElementById('modalUser');
    if (event.target == modal) {
        modal.style.display = "none";
    }
}
</script>

<?php require 'includes/layout_footer.php'; ?>
