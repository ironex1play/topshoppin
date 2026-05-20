<?php
// checkout.php
session_start();
include("config/conn.php");

// Redirigir si no es cliente o no hay sesión
if (!isset($_SESSION['id_cliente']) || $_SESSION['rol'] !== 'cliente') {
    header("Location: index.php"); 
    exit();
}

$id_cliente = $_SESSION['id_cliente'];
$notification_message = '';
$notification_type = '';

// Iniciar una transacción para asegurar la integridad de los datos
$conn->begin_transaction();

try {
    // 1. OBTENER PRODUCTOS DEL CARRITO (con stock actual)
    $sql_items = "
        SELECT 
            c.id_producto, 
            p.nombre, 
            p.precio, 
            p.stock AS stock_disponible,
            c.cantidad
        FROM 
            carrito c
        JOIN 
            producto p ON c.id_producto = p.id_producto
        WHERE 
            c.id_cliente = ?
    ";
    
    $items_carrito = [];
    $total_compra = 0;
    $stmt_items = $conn->prepare($sql_items);

    if (!$stmt_items) {
        throw new Exception("Error de preparación de consulta para carrito.");
    }

    $stmt_items->bind_param("i", $id_cliente);
    $stmt_items->execute();
    $result_items = $stmt_items->get_result();
    
    while ($row = $result_items->fetch_assoc()) {
        $items_carrito[] = $row;
        $total_compra += $row['precio'] * $row['cantidad'];
    }
    $stmt_items->close();

    // 2. VALIDACIÓN DE STOCK Y CARRITO VACÍO
    if (count($items_carrito) === 0) {
        throw new Exception("Tu carrito está vacío. No se puede procesar el pago.");
    }

    foreach ($items_carrito as $item) {
        if ($item['cantidad'] > $item['stock_disponible']) {
            throw new Exception("Stock insuficiente para: " . htmlspecialchars($item['nombre']) . " (Disponible: " . $item['stock_disponible'] . ")");
        }
    }

    // 3. REGISTRAR PEDIDO (CABECERA)
    $sql_pedido = "INSERT INTO pedido (id_cliente, total_pedido, estado) VALUES (?, ?, 'completado')";
    $stmt_pedido = $conn->prepare($sql_pedido);
    
    if (!$stmt_pedido) {
        throw new Exception("Error de preparación de consulta para pedido.");
    }

    $stmt_pedido->bind_param("id", $id_cliente, $total_compra);
    $stmt_pedido->execute();
    $id_pedido = $conn->insert_id; // Obtener el ID del pedido recién creado
    $stmt_pedido->close();

    // 4. REGISTRAR DETALLE DE PEDIDO Y ACTUALIZAR STOCK
    $sql_detalle = "INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)";
    $sql_stock_update = "UPDATE producto SET stock = stock - ? WHERE id_producto = ?";

    foreach ($items_carrito as $item) {
        // A. Registrar Detalle
        $stmt_detalle = $conn->prepare($sql_detalle);
        $stmt_detalle->bind_param("iiid", 
            $id_pedido, 
            $item['id_producto'], 
            $item['cantidad'], 
            $item['precio']
        );
        if (!$stmt_detalle->execute()) {
            throw new Exception("Error al insertar detalle para " . htmlspecialchars($item['nombre']));
        }
        $stmt_detalle->close();

        // B. Actualizar Stock
        $stmt_stock = $conn->prepare($sql_stock_update);
        $stmt_stock->bind_param("ii", $item['cantidad'], $item['id_producto']);
        if (!$stmt_stock->execute()) {
            throw new Exception("Error al actualizar stock para " . htmlspecialchars($item['nombre']));
        }
        $stmt_stock->close();
    }

    // 5. VACIAR CARRITO
    $sql_clear_carrito = "DELETE FROM carrito WHERE id_cliente = ?";
    $stmt_clear = $conn->prepare($sql_clear_carrito);
    $stmt_clear->bind_param("i", $id_cliente);
    $stmt_clear->execute();
    $stmt_clear->close();

    // Si todo fue bien, confirmar la transacción
    $conn->commit();
    
    $notification_message = "🎉 ¡Pago procesado! Tu Pedido #{$id_pedido} ha sido completado.";
    $notification_type = 'success'; 

} catch (Exception $e) {
    // Si algo falla, revertir los cambios
    $conn->rollback();
    $notification_message = "❌ Error al procesar el pago: " . $e->getMessage();
    $notification_type = 'error';
}

$conn->close();

// Guardar notificación y redirigir al carrito para mostrar el mensaje
$_SESSION['notification_message'] = $notification_message;
$_SESSION['notification_type'] = $notification_type;
header("Location: carrito.php");
exit();
?>