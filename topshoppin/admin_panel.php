<?php
// admin_panel.php
session_start();
include("config/conn.php");

// 1. Verificar sesión y rol
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    header("Location: index.php"); 
    exit();
}

// 2. Obtener Categorías para posible futuro uso
$categorias = [];
$sql_cat = "SELECT id_categoria, nombre FROM categoria ORDER BY nombre";
$result_cat = $conn->query($sql_cat);
while ($row = $result_cat->fetch_assoc()) {
    $categorias[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Panel de Administración - TopShoppin</title>
    <link rel="stylesheet" href="style_home.css" /> 
    <style>
        /* Estilos específicos del panel */
        .admin-container {
            max-width: 800px;
            margin: 50px auto;
            background: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
        }
        .admin-container h2 {
            color: #ff5722;
            margin-bottom: 30px;
        }
        .admin-menu {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }
        .btn-admin {
            text-decoration: none;
            background-color: #2f80ed;
            color: white;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .btn-admin:hover {
            background-color: #1e6ec7;
        }
    </style>
</head>
<body>
    <header class="navbar">
        <div class="navbar-center">
            <h1 class="logo" style="color: #ff5722;">TopShoppin Admin Panel</h1>
        </div>
        <div class="navbar-right">
            <span class="user-info" style="background: #ffecb3; border-color: #ffcc80; color: #e65100;">
                <span class="user-icon" style="color: #e65100;">👑</span>
                <strong><?php echo htmlspecialchars($_SESSION['nombre']); ?></strong> (<?php echo htmlspecialchars($_SESSION['rol']); ?>)
            </span>
            <a href="home.php" class="login-btn" style="background-color: #2f80ed;">Ir a Tienda</a>
            <a href="logout.php" class="logout-button">Cerrar sesión</a>
        </div>
    </header>

    <div class="admin-container">
        <h2>🛠️ Panel de Gestión de TopShoppin</h2>
        <p>Bienvenido, **<?php echo htmlspecialchars($_SESSION['nombre']); ?>**. Selecciona una acción:</p>

        <div class="admin-menu">
            <a href="admin_add_product.php" class="btn-admin">➕ Agregar Nuevo Producto</a>
            <a href="#" class="btn-admin" style="background-color: #4CAF50;">📋 Gestionar Pedidos (Pendiente)</a>
        </div>
    </div>
</body>
</html>