<?php
// admin_add_product.php
session_start();
include("config/conn.php");

// 1. Verificar si el usuario es un ADMINISTRADOR
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    header("Location: home.php"); 
    exit();
}

// Directorio donde se guardarán las imágenes (¡Asegúrate de que exista y tenga permisos!)
$UPLOAD_DIR = 'uploads/productos/'; 
$MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB

$error_message = '';
$success_message = '';
$nombre = $descripcion = $precio = $id_categoria = $stock = ''; // Inicializar variables para el formulario

// 2. Obtener Categorías para el formulario
$categorias = [];
$sql_cat = "SELECT id_categoria, nombre FROM categoria ORDER BY nombre";
$result_cat = $conn->query($sql_cat);
if ($result_cat) {
    while ($row = $result_cat->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// 3. Lógica para manejar la inserción del producto
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recoger y limpiar datos
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = floatval($_POST['precio'] ?? 0);
    $id_categoria = (int)$_POST['id_categoria'] ?? 0;
    $stock = (int)$_POST['stock'] ?? 0;
    $imagen_nombre_db = NULL; // Por defecto NULL si no hay subida

    // --- LÓGICA DE SUBIDA DE ARCHIVOS ---
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['imagen']['tmp_name'];
        $file_name = $_FILES['imagen']['name'];
        $file_size = $_FILES['imagen']['size'];
        
        // Extensiones permitidas (ejemplo)
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_ext)) {
            $error_message = "Tipo de archivo no permitido. Solo se aceptan JPG, PNG y GIF.";
        } elseif ($file_size > $MAX_FILE_SIZE) {
            $error_message = "El archivo es demasiado grande. Máximo 5MB.";
        } else {
            // Generar un nombre único
            $new_file_name = uniqid('prod_', true) . '.' . $file_ext;
            $destination = $UPLOAD_DIR . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination)) {
                $imagen_nombre_db = $new_file_name; // Nombre que se guardará en la DB
            } else {
                $error_message = "Error al mover el archivo subido.";
            }
        }
    } else if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
        $error_message = "Error de subida: Código " . $_FILES['imagen']['error'];
    }
    // --- FIN LÓGICA DE SUBIDA DE ARCHIVOS ---

    // Validaciones
    if (empty($nombre) || empty($descripcion) || $precio <= 0 || $id_categoria <= 0) {
        $error_message = "Todos los campos son obligatorios y el precio debe ser válido.";
    } elseif ($stock < 0) {
        $error_message = "El stock no puede ser negativo.";
    } 
    
    // Solo proceder con la inserción si no hay errores
    if (empty($error_message)) {
        // Preparar la consulta SQL de inserción
        $sql_insert = "INSERT INTO producto (nombre, descripcion, precio, id_categoria, stock, imagen) 
                       VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt_insert = $conn->prepare($sql_insert);
        
        if ($stmt_insert) {
            // "ssdiss" - Agregamos la 's' para el nombre de imagen (string)
            $stmt_insert->bind_param("ssdiss", $nombre, $descripcion, $precio, $id_categoria, $stock, $imagen_nombre_db);
            
            if ($stmt_insert->execute()) {
                $success_message = "✅ ¡Producto '{$nombre}' agregado exitosamente!";
                // Limpiar variables del formulario
                $nombre = $descripcion = ''; 
                $precio = $stock = 0;
                $id_categoria = 0;
            } else {
                $error_message = "Error al insertar el producto: " . $conn->error;
            }
            $stmt_insert->close();
        } else {
            $error_message = "Error de preparación de consulta: " . $conn->error;
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Admin - Agregar Producto</title>
    <link rel="stylesheet" href="style_home.css" />
    <style>
        /* Estilos específicos para el formulario de administración (se mantienen) */
        .admin-container {
            max-width: 600px;
            margin: 50px auto;
            background: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .admin-container h2 {
            margin-bottom: 30px;
            color: #ff5722;
            text-align: center;
        }
        .admin-container form label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
            color: #555;
        }
        .admin-container form input[type="text"], 
        .admin-container form textarea, 
        .admin-container form input[type="number"],
        .admin-container form select,
        .admin-container form input[type="file"] { /* Estilo para file */
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .admin-container form textarea {
            resize: vertical;
        }
        .btn-submit {
            background-color: #ff5722;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 25px;
            width: 100%;
            transition: background-color 0.3s;
        }
        .btn-submit:hover {
            background-color: #e64a19;
        }
        .error, .success {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 600;
        }
        .error {
            background-color: #ffdddd;
            color: #d8000c;
            border: 1px solid #d8000c;
        }
        .success {
            background-color: #ddffdd;
            color: #270;
            border: 1px solid #270;
        }
    </style>
</head>

<body>
    <header class="navbar">
        <div class="navbar-left">
            <a href="home.php" class="menu-button" style="background-color: #333;">Volver a Tienda</a>
        </div>
        
        <div class="navbar-center">
            <a href="home.php" class="logo">TopShoppin</a>
        </div>
        
        <div class="navbar-right">
            <span class="user-info" style="background: #ffecb3; border-color: #ffcc80; color: #e65100;">
                <span class="user-icon" style="color: #e65100;">👑</span>
                <strong><?php echo htmlspecialchars($_SESSION['nombre']); ?></strong> (<?php echo htmlspecialchars($_SESSION['rol']); ?>)
            </span>
            <a href="logout.php" class="logout-button">Cerrar sesión</a>
        </div>
    </header>

    <div class="admin-container">
        <h2>🛍️ Agregar Nuevo Producto</h2>

        <?php if (!empty($error_message)): ?>
            <div class="error"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <form method="POST" action="admin_add_product.php" enctype="multipart/form-data">
            <label for="nombre">Nombre del Producto:</label>
            <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($nombre) ?>" required />

            <label for="descripcion">Descripción:</label>
            <textarea id="descripcion" name="descripcion" rows="4" required><?= htmlspecialchars($descripcion) ?></textarea>

            <label for="precio">Precio ($):</label>
            <input type="number" id="precio" name="precio" step="0.01" min="0.01" value="<?= htmlspecialchars($precio) ?>" required />

            <label for="id_categoria">Categoría:</label>
            <select id="id_categoria" name="id_categoria" required>
                <option value="">-- Seleccione una Categoría --</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= $cat['id_categoria'] ?>" 
                        <?= (isset($id_categoria) && $id_categoria == $cat['id_categoria']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="stock">Stock Disponible:</label>
            <input type="number" id="stock" name="stock" min="0" value="<?= htmlspecialchars($stock) ?>" required />

            <label for="imagen">Imagen del Producto (Max 5MB):</label>
            <input type="file" id="imagen" name="imagen" accept="image/*" />
            
            <button type="submit" class="btn-submit">GUARDAR PRODUCTO</button>
        </form>
    </div>
</body>
</html>