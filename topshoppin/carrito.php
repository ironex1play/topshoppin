<?php
// carrito.php
session_start();
include("config/conn.php");

// 1. Redirigir si no hay sesión activa de cliente
if (!isset($_SESSION['id_cliente']) || $_SESSION['rol'] !== 'cliente') {
    header("Location: index.php"); 
    exit();
}

$id_cliente = $_SESSION['id_cliente'];

// Recuperar mensaje de notificación si existe en la sesión
$notification_message = $_SESSION['notification_message'] ?? '';
$notification_type = $_SESSION['notification_type'] ?? '';

// Limpiar la sesión inmediatamente después de leer el mensaje
unset($_SESSION['notification_message']);
unset($_SESSION['notification_type']);

// 2. LÓGICA PARA ELIMINAR PRODUCTO (usando GET para la URL simple)
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['id_carrito'])) {
    $id_carrito_remove = (int)$_GET['id_carrito'];

    // Eliminación segura: solo permite eliminar items que pertenezcan al cliente actual
    $sql_delete = "DELETE FROM carrito WHERE id_carrito = ? AND id_cliente = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    
    if ($stmt_delete) {
        $stmt_delete->bind_param("ii", $id_carrito_remove, $id_cliente);
        
        if ($stmt_delete->execute() && $stmt_delete->affected_rows > 0) {
            // Guardar el mensaje y el tipo en la sesión antes de redirigir
            $_SESSION['notification_message'] = 'Producto eliminado del carrito.';
            $_SESSION['notification_type'] = 'remove_success'; 
        } else {
            $_SESSION['notification_message'] = 'Error al eliminar el producto. ❌';
            $_SESSION['notification_type'] = 'error';
        }
        $stmt_delete->close();
    } else {
        $_SESSION['notification_message'] = 'Error de preparación de consulta. ❌';
        $_SESSION['notification_type'] = 'error';
    }
    
    // Redirigir para limpiar el parámetro GET de la URL
    header("Location: carrito.php");
    exit();
}

// 3. OBTENER PRODUCTOS DEL CARRITO
// ... (código de obtención de items se mantiene igual)
$sql_carrito_items = "
    SELECT 
        c.id_carrito, 
        p.nombre, 
        p.precio, 
        c.cantidad,
        (p.precio * c.cantidad) AS subtotal
    FROM 
        carrito c
    JOIN 
        producto p ON c.id_producto = p.id_producto
    WHERE 
        c.id_cliente = ?
    ORDER BY 
        c.id_carrito DESC
";

$items_carrito = [];
$total_compra = 0;
$stmt_items = $conn->prepare($sql_carrito_items);

if ($stmt_items) {
    $stmt_items->bind_param("i", $id_cliente);
    $stmt_items->execute();
    $result_items = $stmt_items->get_result();
    
    while ($row = $result_items->fetch_assoc()) {
        $items_carrito[] = $row;
        $total_compra += $row['subtotal'];
    }
    $stmt_items->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>TopShoppin - Mi Carrito</title> 
    <link rel="stylesheet" href="style_home.css" />
</head>

<body>
    <div id="toastNotification" class="toast-notification">
        <span class="toast-icon">🛒</span> 
    </div>

    <header class="navbar">
        <div class="navbar-left">
            <a href="home.php" class="menu-button">VOLVER A TIENDA</a>
        </div>
        
        <div class="navbar-center">
            <a href="home.php" class="logo">TopShoppin</a>
        </div>
        
        <div class="navbar-right">
            <span class="user-info">
                <span class="user-icon">👤</span>
                <strong><?php echo htmlspecialchars($_SESSION['nombre']); ?></strong> (<?php echo htmlspecialchars($_SESSION['rol']); ?>)
            </span>
            
            <a href="logout.php" class="logout-button">Cerrar sesión</a>
        </div>
    </header>

    <div class="carrito-container">
        <h2>🛍️ Resumen de tu Carrito</h2> 

        <?php if (count($items_carrito) > 0): ?>
            <table class="carrito-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Precio Unitario</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                        <th>Eliminar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items_carrito as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['nombre']) ?></td>
                        <td>$<?= number_format($item['precio'], 2) ?></td>
                        <td><?= (int)$item['cantidad'] ?></td>
                        <td>$<?= number_format($item['subtotal'], 2) ?></td>
                        <td>
                            <a href="carrito.php?action=remove&id_carrito=<?= (int)$item['id_carrito'] ?>" 
                               class="btn-remove" 
                               title="Eliminar producto">
                               &times; 
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="carrito-total">
                Total de la Compra: $<?= number_format($total_compra, 2) ?>
            </div>

            <div class="carrito-actions">
                <a href="home.php" class="logout-button">Seguir Comprando</a> 
                <a href="checkout.php" 
                   class="btn-checkout"
                   onclick="return confirm('¿Estás seguro de que quieres proceder al pago de $<?= number_format($total_compra, 2) ?>?')">
                    Proceder al Pago
                </a>
            </div>

        <?php else: ?>
            <p style="text-align: center; padding: 50px; font-size: 1.1rem; color: #555;">
                Tu carrito está vacío. ¡Empieza a comprar!
            </p>
            <div style="text-align: center;">
                <a href="home.php" class="btn-checkout">Ver Productos</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function showToast(message, type) {
            const toast = document.getElementById("toastNotification");
            
            toast.classList.remove('remove');

            if (type === 'remove_success' || type === 'error') {
                toast.classList.add('remove');
                toast.innerHTML = (type === 'remove_success' ? `<span class="toast-icon">🗑️</span> ${message}` : `<span class="toast-icon">❌</span> ${message}`);
            } else {
                toast.style.backgroundColor = '#4CAF50'; 
                toast.innerHTML = `<span class="toast-icon">🛒</span> ${message}`;
            }

            toast.classList.add("show");
            
            setTimeout(function(){ 
                toast.classList.remove("show"); 
            }, 3000); 
        }

        const notificationMessage = "<?php echo htmlspecialchars($notification_message); ?>";
        const notificationType = "<?php echo htmlspecialchars($notification_type); ?>";

        if (notificationMessage) {
            showToast(notificationMessage, notificationType);
        }
    </script>
</body>
</html>