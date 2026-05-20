<?php
// home.php
session_start();
include("config/conn.php");

// Si no hay sesión, se redirige al login
if (!isset($_SESSION['id_cliente'])) {
    header("Location: index.php"); 
    exit();
}

$id_cliente = $_SESSION['id_cliente'];
$notification_message = '';
$busqueda = trim($_GET['search'] ?? '');

// 1. Obtener Categorías
$categorias = [];
$sql_cat = "SELECT id_categoria, nombre FROM categoria ORDER BY nombre";
$result_cat = $conn->query($sql_cat);
if ($result_cat) {
    while ($row = $result_cat->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// 2. Añadir al carrito
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_producto_add'])) {
    if ($_SESSION['rol'] === 'cliente') {

        $id_producto_add = (int)$_POST['id_producto_add'];
        $cantidad = 1;

        $sql_carrito = "INSERT INTO carrito (id_cliente, id_producto, cantidad) VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)";
        $stmt_carrito = $conn->prepare($sql_carrito);
        
        if ($stmt_carrito) {
            $stmt_carrito->bind_param("iii", $id_cliente, $id_producto_add, $cantidad);
            if ($stmt_carrito->execute()) {
                $notification_message = '¡Producto añadido al carrito con éxito! ✅';
            } else {
                $notification_message = 'Error al añadir producto al carrito. ❌';
            }
            $stmt_carrito->close();
        } else {
            $notification_message = 'Error de preparación de consulta.';
        }
    } else {
        $notification_message = '⛔ Los administradores no pueden añadir productos al carrito.';
    }
}

// 3. Filtrado de productos
$categoriaSeleccionada = $_GET['cat'] ?? 'Todo';

$sql_productos = "SELECT p.*, c.nombre as categoria_nombre 
                  FROM producto p 
                  JOIN categoria c ON p.id_categoria = c.id_categoria 
                  WHERE 1=1";

$params = [];
$types = '';

if ($categoriaSeleccionada !== 'Todo' && is_numeric($categoriaSeleccionada)) {
    $sql_productos .= " AND p.id_categoria = ?";
    $params[] = $categoriaSeleccionada;
    $types .= 'i';
}

if (!empty($busqueda)) {
    $sql_productos .= " AND (p.nombre LIKE ? OR p.descripcion LIKE ?)";
    $busqueda_like = "%" . $busqueda . "%";
    $params[] = $busqueda_like;
    $params[] = $busqueda_like;
    $types .= 'ss';
}

$productos = [];
$stmt_prod = $conn->prepare($sql_productos);

if ($stmt_prod) {

    // ✅ SOLUCIÓN AL ERROR (LÍNEA 83)
    if (!empty($params)) {
        $bind_params = [];
        $bind_params[] = & $types;

        foreach ($params as $key => $value) {
            $bind_params[] = & $params[$key];
        }

        call_user_func_array([$stmt_prod, 'bind_param'], $bind_params);
    }

    $stmt_prod->execute();
    $result_prod = $stmt_prod->get_result();

    while ($row = $result_prod->fetch_assoc()) {
        $productos[] = $row;
    }

    $stmt_prod->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>TopShoppin - Inicio</title>
    <link rel="stylesheet" href="style_home.css" />
</head>
<body>
    <div id="toastNotification" class="toast-notification">
        <span class="toast-icon">🛒</span> 
    </div>

    <header class="navbar">
        <div class="navbar-left">
            <a href="perfil.php" class="menu-button" style="background-color: #2f80ed;">PERFIL ⚙️</a>
            
            <form method="GET" action="home.php" style="display: inline;">
                <input type="text" name="search" class="search-bar" placeholder="Buscar productos" value="<?php echo htmlspecialchars($busqueda); ?>" />
                <input type="hidden" name="cat" value="<?php echo htmlspecialchars($categoriaSeleccionada); ?>" />
                <button type="submit" style="display:none;"></button>
            </form>
        </div>
        
        <div class="navbar-center">
            <a href="home.php" class="logo">TopShoppin</a>
        </div>
        
        <div class="navbar-right">
            <span class="user-info">
                <span class="user-icon">👤</span>
                <strong><?php echo htmlspecialchars($_SESSION['nombre']); ?></strong> (<?php echo htmlspecialchars($_SESSION['rol']); ?>)
            </span>
            
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'administrador'): ?>
                <a href="admin_panel.php" class="logout-button" style="background-color: #ff5722; padding: 0.5rem 0.8rem;">Panel Admin</a>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'cliente'): ?>
                <a href="carrito.php" class="cart-icon">🛒</a>
            <?php endif; ?>
            <a href="logout.php" class="logout-button">Cerrar sesión</a>
        </div>
    </header>

    <div class="promo-title">
        <h2>✨ ¡Descubre la mejor moda solo en TopShoppin! ✨</h2>
    </div>

    <nav class="categories">
        <ul>
            <li><a href="home.php?cat=Todo" class="<?= ($categoriaSeleccionada == 'Todo' ? 'active' : '') ?>">Todo</a></li>
            <?php 
            $cat_active = $categoriaSeleccionada;
            foreach ($categorias as $cat): ?>
                <li>
                    <a href="home.php?cat=<?= $cat['id_categoria'] ?>&search=<?= htmlspecialchars($busqueda) ?>" 
                       class="<?= ($cat_active == $cat['id_categoria'] ? 'active' : '') ?>">
                        <?= htmlspecialchars($cat['nombre']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <main class="product-grid">
        <?php if (count($productos) > 0): ?>
            <?php foreach ($productos as $producto): ?>
                <div class="card">
                    <div class="card-img">
                        <?php if (!empty($producto['imagen'])): ?>
                            <img src="uploads/productos/<?= htmlspecialchars($producto['imagen']) ?>" 
                                 alt="<?= htmlspecialchars($producto['nombre']) ?>"
                                 style="width: 100%; height: 100%; object-fit: cover;" />
                        <?php else: ?>
                            <span style="font-size: 2rem;">📦</span> 
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <h3><?= htmlspecialchars($producto['nombre']) ?></h3>
                        <p style="font-size: 0.9rem; margin-bottom: 5px;"><?= htmlspecialchars($producto['descripcion']) ?></p>
                        <p><strong>$<?= number_format($producto['precio'], 2) ?></strong></p>
                        <p style="font-size: 0.8rem; color: #aaa;">Cat: <?= htmlspecialchars($producto['categoria_nombre']) ?></p>

                        <?php if ($_SESSION['rol'] === 'cliente'): ?>
                            <form method="POST" action="home.php" style="margin-top: 10px;">
                                <input type="hidden" name="id_producto_add" value="<?= $producto['id_producto'] ?>">
                                <button type="submit" class="add-to-cart-btn">Añadir al Carrito</button>
                            </form>
                        <?php else: ?>
                            <a href="admin_panel.php" class="add-to-cart-btn" style="background-color: #ccc; cursor: pointer;">Ver en Admin</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="grid-column: 1 / -1; text-align: center; padding: 50px;">No se encontraron productos que coincidan con tu búsqueda.</p>
        <?php endif; ?>
    </main>
    
    <script>
        function showToast(message) {
            const toast = document.getElementById("toastNotification");
            
            if (message.includes('Error') || message.includes('❌') || message.includes('⛔')) {
                toast.classList.add('remove');
                toast.innerHTML = `<span class="toast-icon">❌</span> ${message}`;
            } else {
                toast.classList.remove('remove');
                toast.style.backgroundColor = '#4CAF50';
                toast.innerHTML = `<span class="toast-icon">🛒</span> ${message}`;
            }

            toast.classList.add("show");
            
            setTimeout(function(){ 
                toast.classList.remove("show"); 
            }, 3000); 
        }

        const notificationMessage = <?php echo json_encode($notification_message); ?>;

        if (notificationMessage) {
            showToast(notificationMessage);
        }
    </script>
</body>
</html>
```
