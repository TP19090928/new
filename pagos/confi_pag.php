<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar si se proporcionó un ID de pedido
if (!isset($_GET['pedido_id'])) {
    header("Location: carrito.php");
    exit();
}

$pedido_id = (int)$_GET['pedido_id'];
$user_id = (int)$_SESSION['user_id'];

// Configuración de la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "innovasport_db";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 1. Obtener información del usuario
$query_user = "SELECT * FROM usuarios WHERE id = ?";
$stmt_user = $conn->prepare($query_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();

// 2. Obtener información del pedido
$query_pedido = "SELECT p.*, pa.metodo_pago, pa.monto_total, pa.fecha_creacion as fecha_pago, pa.datos_pago
                 FROM pedidos p 
                 JOIN pagos pa ON p.pago_id = pa.id 
                 WHERE p.id = ? AND p.usuario_id = ?";
$stmt_pedido = $conn->prepare($query_pedido);
$stmt_pedido->bind_param("ii", $pedido_id, $user_id);
$stmt_pedido->execute();
$pedido = $stmt_pedido->get_result()->fetch_assoc();

if (!$pedido) {
    header("Location: carrito.php");
    exit();
}

// Decodificar datos de pago
$datos_pago = json_decode($pedido['datos_pago'], true) ?? [];

// 3. Obtener productos comprados
$query_productos = "SELECT dp.*, pr.nombre, pr.precio, pr.imagen 
                    FROM detalles_pedido dp
                    JOIN productos pr ON dp.producto_id = pr.id 
                    WHERE dp.pedido_id = ?";
$stmt_productos = $conn->prepare($query_productos);
$stmt_productos->bind_param("i", $pedido_id);
$stmt_productos->execute();
$productos = $stmt_productos->get_result()->fetch_all(MYSQLI_ASSOC);

// 4. Generar automáticamente datos de envío si no existen
$envio = null;
$query_envio = "SELECT * FROM envios WHERE pedido_id = ?";
$stmt_envio = $conn->prepare($query_envio);
$stmt_envio->bind_param("i", $pedido_id);
$stmt_envio->execute();
$envio = $stmt_envio->get_result()->fetch_assoc();

// Si no existe envío, crear uno automáticamente
if (!$envio) {
    // Generar número de guía único
    $numero_guia = 'GUI-' . date('Ymd') . '-' . str_pad($pedido_id, 5, '0', STR_PAD_LEFT);
    
    // Calcular fecha estimada de entrega (3-5 días hábiles)
    $fecha_estimada = date('Y-m-d', strtotime('+3 weekdays'));
    
    $transportistas = ['DHL', 'FedEx', 'UPS', 'Correos Express'];
    $transportista = $transportistas[array_rand($transportistas)];
    
    $insert_envio = "INSERT INTO envios (pedido_id, direccion_envio, ciudad, codigo_postal, pais, 
                      transportista, numero_guia, fecha_envio, fecha_estimada, estado, costo_envio, notas)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, 'preparacion', ?, ?)";
    
    $stmt_insert_envio = $conn->prepare($insert_envio);
    $costo_envio = $pedido['envio'];
    $notas = "Envío generado automáticamente al confirmar el pago";
    
    // Crear variables para todos los parámetros
    $direccion_envio = $pedido['direccion_envio'];
    $ciudad = $pedido['ciudad'];
    $codigo_postal = $pedido['codigo_postal'];
    $pais = $pedido['pais'];
    
    $stmt_insert_envio->bind_param("isssssssds", 
        $pedido_id, 
        $direccion_envio,
        $ciudad,
        $codigo_postal,
        $pais,
        $transportista,
        $numero_guia,
        $fecha_estimada,
        $costo_envio,
        $notas
    );
    
    if ($stmt_insert_envio->execute()) {
        $envio_id = $stmt_insert_envio->insert_id;
        
        // Recuperar el envío recién creado
        $stmt_envio->execute();
        $envio = $stmt_envio->get_result()->fetch_assoc();
    }
    $stmt_insert_envio->close();
}

// 5. Generar automáticamente factura si no existe
$factura = null;
$query_factura = "SELECT * FROM facturas WHERE pedido_id = ?";
$stmt_factura = $conn->prepare($query_factura);
$stmt_factura->bind_param("i", $pedido_id);
$stmt_factura->execute();
$factura = $stmt_factura->get_result()->fetch_assoc();

// Si no existe factura, crear una automáticamente
if (!$factura) {
    // Generar número de factura único
    $numero_factura = 'FAC-' . date('Ymd') . '-' . str_pad($pedido_id, 5, '0', STR_PAD_LEFT);
    
    // Calcular fecha de vencimiento (30 días)
    $fecha_vencimiento = date('Y-m-d', strtotime('+30 days'));
    
    $insert_factura = "INSERT INTO facturas (numero_factura, pedido_id, id_usuario, fecha_emision, 
                       fecha_vencimiento, subtotal, impuestos, descuentos, envio, total, estado, metodo_pago, detalles)
                      VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, 'pagada', ?, ?)";
    
    $stmt_insert_factura = $conn->prepare($insert_factura);
    $detalles = "Factura generada automáticamente para el pedido #" . $pedido['numero_pedido'];
    
    // Crear variables para todos los parámetros
    $subtotal = (float)$pedido['subtotal'];
    $impuestos = (float)$pedido['impuestos'];
    $descuentos = 0.00;
    $envio_costo = (float)$pedido['envio'];
    $total = (float)$pedido['total'];
    $metodo_pago = $pedido['metodo_pago'];
    
    // CORRECCIÓN: La cadena de tipos debe tener exactamente 12 caracteres para 12 parámetros
    $stmt_insert_factura->bind_param("siisdddddss", 
        $numero_factura, 
        $pedido_id, 
        $user_id, 
        $fecha_vencimiento,
        $subtotal,
        $impuestos,
        $descuentos,
        $envio_costo,
        $total,
        $metodo_pago,
        $detalles
    );
    
    if ($stmt_insert_factura->execute()) {
        $factura_id = $stmt_insert_factura->insert_id;
        
        // Actualizar el envío con el ID de la factura si existe
        if (isset($envio['id_envio'])) {
            $update_envio = "UPDATE envios SET id_factura = ? WHERE id_envio = ?";
            $stmt_update_envio = $conn->prepare($update_envio);
            $stmt_update_envio->bind_param("ii", $factura_id, $envio['id_envio']);
            $stmt_update_envio->execute();
            $stmt_update_envio->close();
        }
        
        // Insertar items de la factura
        foreach ($productos as $producto) {
            $impuesto_item = $producto['precio_unitario'] * 0.15; // 15% de impuesto
            $insert_item = "INSERT INTO factura_items (id_factura, id_producto, descripcion, cantidad, 
                           precio_unitario, impuesto, descuento, subtotal)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt_insert_item = $conn->prepare($insert_item);
            $descripcion = $producto['nombre'];
            
            // Crear variables para todos los parámetros
            $id_producto = $producto['producto_id'];
            $cantidad = $producto['cantidad'];
            $precio_unitario = (float)$producto['precio_unitario'];
            $descuento_item = 0.00;
            $subtotal_item = (float)$producto['subtotal'];
            
            $stmt_insert_item->bind_param("iisidddd", 
                $factura_id, 
                $id_producto, 
                $descripcion,
                $cantidad, 
                $precio_unitario, 
                $impuesto_item,
                $descuento_item, 
                $subtotal_item
            );
            $stmt_insert_item->execute();
            $stmt_insert_item->close();
        }
        
        // Recuperar la factura recién creada
        $stmt_factura->execute();
        $factura = $stmt_factura->get_result()->fetch_assoc();
    }
    $stmt_insert_factura->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación de Compra - InnovaSport</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #4A6B57;
            --secondary-color: #D4B483;
            --accent-color: #A38A6D;
            --light-color: #F5F0E6;
            --dark-color: #2C3E33;
            --success-color: #4A6B57;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--light-color);
            padding: 20px;
        }
        
        .confirmation-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
            padding: 30px;
            margin-bottom: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .confirmation-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .confirmation-icon {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .section-title {
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
            color: var(--dark-color);
        }
        
        .product-img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border-radius: 5px;
            background: #f8f9fa;
            padding: 5px;
        }
        
        .summary-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        
        .info-label {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .product-card {
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .product-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .shipping-info {
            background-color: #e9f7fe;
            border-left: 4px solid var(--accent-color);
            padding: 15px;
            border-radius: 0 5px 5px 0;
            margin-bottom: 20px;
        }
        
        .invoice-info {
            background-color: #e8f5e9;
            border-left: 4px solid #4caf50;
            padding: 15px;
            border-radius: 0 5px 5px 0;
            margin-bottom: 20px;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-procesando {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-enviado {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .status-en-camino {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-entregado {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .status-cancelado {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn-action {
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .btn-store {
            background-color: var(--primary-color);
            color: white;
            border: 2px solid var(--primary-color);
        }
        
        .btn-store:hover {
            background-color: var(--dark-color);
            border-color: var(--dark-color);
            color: white;
        }
        
        .btn-invoice {
            background-color: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        .btn-invoice:hover {
            background-color: var(--light-color);
            color: var(--dark-color);
            border-color: var(--dark-color);
        }
        
        .btn-track {
            background-color: #4caf50;
            color: white;
            border: 2px solid #4caf50;
        }
        
        .btn-track:hover {
            background-color: #3d8b40;
            border-color: #3d8b40;
            color: white;
        }
        
        .btn-action i {
            margin-right: 8px;
            font-size: 1.1rem;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
            margin: 20px 0;
        }
        
        .timeline:before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #ddd;
        }
        
        .timeline-step {
            position: relative;
            margin-bottom: 20px;
        }
        
        .timeline-step:last-child {
            margin-bottom: 0;
        }
        
        .timeline-step:before {
            content: '';
            position: absolute;
            left: -30px;
            top: 5px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary-color);
            border: 3px solid white;
        }
        
        .timeline-step.active:before {
            background: var(--primary-color);
        }
        
        .timeline-step.completed:before {
            background: #4caf50;
        }
        
        .timeline-content {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .timeline-date {
            font-size: 0.8rem;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="confirmation-header">
            <div class="confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>¡Gracias por tu compra, <?php echo htmlspecialchars(explode(' ', $user['nombre_completo'])[0]); ?>!</h2>
            <p class="lead">Tu pedido #<?php echo $pedido['numero_pedido']; ?> ha sido procesado exitosamente</p>
            <p>Recibirás un correo de confirmación en <strong><?php echo htmlspecialchars($user['email']); ?></strong></p>
        </div>

        <!-- Progreso del pedido -->
        <div class="mb-4">
            <h4 class="section-title"><i class="fas fa-list-check me-2"></i>Progreso del Pedido</h4>
            <div class="timeline">
                <div class="timeline-step <?php echo ($pedido && $pedido['estado'] != 'cancelado') ? 'completed' : ''; ?>">
                    <div class="timeline-content">
                        <h5 class="mb-1">Pedido Confirmado</h5>
                        <p class="mb-0">Hemos recibido tu pedido correctamente</p>
                        <div class="timeline-date"><?php echo $pedido ? date('d/m/Y H:i', strtotime($pedido['fecha_creacion'])) : ''; ?></div>
                    </div>
                </div>
                
                <div class="timeline-step <?php echo ($pedido && in_array($pedido['estado'], ['enviado', 'entregado'])) ? 'completed' : (($pedido && $pedido['estado'] == 'procesando') ? 'active' : ''); ?>">
                    <div class="timeline-content">
                        <h5 class="mb-1">En Preparación</h5>
                        <p class="mb-0">Estamos preparando tu pedido para el envío</p>
                        <?php if ($pedido && in_array($pedido['estado'], ['enviado', 'entregado'])): ?>
                            <div class="timeline-date"><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_creacion']) + 86400); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($envio): ?>
                <div class="timeline-step <?php echo ($pedido && in_array($pedido['estado'], ['enviado', 'entregado'])) ? 'completed' : ''; ?>">
                    <div class="timeline-content">
                        <h5 class="mb-1">Enviado</h5>
                        <p class="mb-0">Tu pedido ha sido enviado</p>
                        <?php if ($pedido && $pedido['estado'] == 'enviado'): ?>
                            <div class="timeline-date"><?php echo date('d/m/Y H:i', strtotime($envio['fecha_envio'])); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="timeline-step <?php echo ($pedido && $pedido['estado'] == 'entregado') ? 'completed' : ''; ?>">
                    <div class="timeline-content">
                        <h5 class="mb-1">Entregado</h5>
                        <p class="mb-0">Tu pedido ha sido entregado</p>
                        <?php if ($pedido && $pedido['estado'] == 'entregado' && $envio['fecha_entrega']): ?>
                            <div class="timeline-date"><?php echo date('d/m/Y H:i', strtotime($envio['fecha_entrega'])); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($pedido): ?>
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Número de pedido:</span>
                    <strong><?php echo $pedido['numero_pedido']; ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Fecha del pedido:</span>
                    <span><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_creacion'])); ?></span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Estado del pedido:</span>
                    <span class="status-badge status-<?php echo str_replace(' ', '-', $pedido['estado']); ?>">
                        <?php echo ucfirst($pedido['estado']); ?>
                    </span>
                </div>
                <?php if ($pedido['fecha_actualizacion']): ?>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Última actualización:</span>
                    <span><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_actualizacion'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($envio): ?>
        <div class="shipping-info">
            <h4><i class="fas fa-shipping-fast me-2"></i>Información de Envío</h4>
            <p class="mb-1"><strong>Transportista:</strong> <?php echo htmlspecialchars($envio['transportista']); ?></p>
            <p class="mb-1"><strong>Número de seguimiento:</strong> <?php echo htmlspecialchars($envio['numero_guia']); ?></p>
            <p class="mb-1"><strong>Estado:</strong> <span class="text-capitalize"><?php echo htmlspecialchars($envio['estado']); ?></span></p>
            <?php if ($envio['fecha_estimada']): ?>
            <p class="mb-0"><strong>Fecha estimada de entrega:</strong> <?php echo date('d/m/Y', strtotime($envio['fecha_estimada'])); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($factura): ?>
        <div class="invoice-info">
            <h4><i class="fas fa-file-invoice-dollar me-2"></i>Información de Factura</h4>
            <p class="mb-1"><strong>Número de factura:</strong> <?php echo htmlspecialchars($factura['numero_factura']); ?></p>
            <p class="mb-1"><strong>Fecha de emisión:</strong> <?php echo date('d/m/Y', strtotime($factura['fecha_emision'])); ?></p>
            <p class="mb-0"><strong>Estado:</strong> <span class="text-capitalize"><?php echo htmlspecialchars($factura['estado']); ?></span></p>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <h4 class="section-title"><i class="fas fa-truck me-2"></i>Envío a</h4>
                <div class="mb-3">
                    <p>
                        <strong><?php echo htmlspecialchars($user['nombre_completo']); ?></strong><br>
                        <?php echo htmlspecialchars($pedido['direccion_envio']); ?><br>
                        <?php echo htmlspecialchars($pedido['ciudad']); ?>, <?php echo htmlspecialchars($pedido['codigo_postal']); ?><br>
                        <?php echo htmlspecialchars($pedido['pais']); ?><br>
                        Teléfono: <?php echo htmlspecialchars($user['telefono']); ?>
                    </p>
                </div>
                
                <h4 class="section-title"><i class="fas fa-credit-card me-2"></i>Método de Pago</h4>
                <div class="mb-3">
                    <p>
                        <?php 
                        $metodo_pago = '';
                        switch($pedido['metodo_pago']) {
                            case 'tarjeta': 
                                $metodo_pago = 'Tarjeta de Crédito/Débito'; 
                                break;
                            case 'paypal': 
                                $metodo_pago = 'PayPal'; 
                                break;
                            case 'transferencia': 
                                $metodo_pago = 'Transferencia Bancaria'; 
                                break;
                            default: 
                                $metodo_pago = htmlspecialchars($pedido['metodo_pago']);
                        }
                        echo $metodo_pago;
                        ?>
                    </p>
                    <?php if(isset($datos_pago['tarjeta'])): ?>
                    <p class="text-muted">
                        Terminación: •••• <?php echo htmlspecialchars($datos_pago['tarjeta']); ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-6">
                <h4 class="section-title"><i class="fas fa-receipt me-2"></i>Resumen del Pago</h4>
                <div class="summary-card">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Número de transacción:</span>
                        <span>#<?php echo $pedido['pago_id']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Fecha de pago:</span>
                        <span><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pago'])); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span>Estado de pago:</span>
                        <span class="text-capitalize badge bg-success">
                            Completado
                        </span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($pedido['subtotal'], 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Envío:</span>
                        <span>$<?php echo number_format($pedido['envio'], 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span>Impuestos:</span>
                        <span>$<?php echo number_format($pedido['impuestos'], 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total:</span>
                        <span>$<?php echo number_format($pedido['total'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <h4 class="section-title mt-4"><i class="fas fa-box-open me-2"></i>Productos Comprados</h4>
        
        <?php if(count($productos) > 0): ?>
            <div class="row">
                <?php foreach ($productos as $producto): ?>
                    <div class="col-md-6">
                        <div class="product-card">
                            <div class="d-flex">
                                <?php if (!empty($producto['imagen'])): ?>
                                    <img src="../<?php echo htmlspecialchars($producto['imagen']); ?>" class="product-img me-3">
                                <?php else: ?>
                                    <div class="product-img me-3 d-flex align-items-center justify-content-center">
                                        <i class="fas fa-box-open text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($producto['nombre']); ?></h5>
                                    <p class="mb-1 text-muted">Cantidad: <?php echo $producto['cantidad']; ?></p>
                                    <p class="mb-1">Precio unitario: $<?php echo number_format($producto['precio_unitario'], 2); ?></p>
                                    <p class="fw-bold">Subtotal: $<?php echo number_format($producto['subtotal'], 2); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
        <?php else: ?>
            <div class="alert alert-warning">No se encontraron productos en este pedido.</div>
        <?php endif; ?>

        <div class="action-buttons">
            <a href="../productos/pro_user.php" class="btn-action btn-store">
                <i class="fas fa-store"></i> Volver a la Tienda
            </a>
            <?php if ($envio): ?>
            <a href="#" class="btn-action btn-track">
                <i class="fas fa-truck-fast"></i> Seguir Envío
            </a>
            <?php endif; ?>
            <?php if ($pedido): ?>
            <a href="../pagos/factura.php?id_pedido=<?php echo $pedido['id']; ?>" class="btn-action btn-invoice">
                <i class="fas fa-file-invoice-dollar"></i> Ver Factura
            </a>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>