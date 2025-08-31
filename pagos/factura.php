<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id_pedido'])) {
    header("Location: ../carrito.php");
    exit();
}

// Conexión a base de datos
$conn = new mysqli("localhost", "root", "", "innovasport_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id_pedido = (int)$_GET['id_pedido'];
$user_id = (int)$_SESSION['user_id'];

// Obtener datos del usuario
$user = $conn->query("SELECT * FROM usuarios WHERE id = $user_id")->fetch_assoc();

// Obtener datos del pedido
$pedido = $conn->query("SELECT p.*, pa.metodo_pago, pa.monto_total, pa.fecha_creacion as fecha_pago 
                        FROM pedidos p 
                        JOIN pagos pa ON p.pago_id = pa.id 
                        WHERE p.id = $id_pedido AND p.usuario_id = $user_id")->fetch_assoc();

if (!$pedido) {
    header("Location: ../carrito.php");
    exit();
}

// Obtener productos del pedido
$productos = $conn->query("SELECT dp.*, pr.nombre, pr.precio 
                           FROM detalles_pedido dp 
                           JOIN productos pr ON dp.producto_id = pr.id 
                           WHERE dp.pedido_id = $id_pedido")->fetch_all(MYSQLI_ASSOC);

// Calcular subtotal si no está en la base de datos
$subtotal = 0;
foreach ($productos as $producto) {
    $subtotal += $producto['precio_unitario'] * $producto['cantidad'];
}

// Si el pedido no tiene subtotal en la BD, calcularlo
if ($pedido['subtotal'] == 0) {
    $pedido['subtotal'] = $subtotal;
}

// Generar número de factura
$numero_factura = 'INV-' . date('Ymd') . '-' . str_pad($id_pedido, 4, '0', STR_PAD_LEFT);

// Datos de la empresa
$empresa = [
    'nombre' => 'INNOVASPORT S.A. de C.V',
    'direccion' => 'Av. Deportiva #123, San Salvador',
    'telefono' => '+503 2121 2828',
    'email' => 'ventas@innovasport.com',
    'web' => 'www.innovasport.com',
    'rut' => '0614-271001-102-5',
    /* 'logo' => 'logo.png' */
];

// Función para guardar respaldo HTML
function guardarFactura($contenido, $numero_factura) {
    $carpeta = 'respaldo_factura';
    if (!file_exists($carpeta)) {
        mkdir($carpeta, 0777, true);
    }
    $filename = $carpeta . '/Factura_' . $numero_factura . '.html';
    file_put_contents($filename, $contenido);
}

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura <?php echo $numero_factura; ?></title>
    <style>
        :root {
            --color-primary: #4361ee;
            --color-secondary: #3f37c9;
            --color-accent: #4895ef;
            --color-light: #f8f9fa;
            --color-dark: #212529;
            --color-success: #4cc9f0;
            --color-danger: #f72585;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7ff;
            color: var(--color-dark);
            line-height: 1.6;
            margin: 0;
            padding: 20px;
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .invoice-header {
            background: linear-gradient(135deg, var(--color-primary), var(--color-secondary));
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .company-logo {
            max-width: 120px;
            filter: brightness(0) invert(1);
        }
        
        .invoice-title {
            text-align: right;
        }
        
        .invoice-title h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }
        
        .invoice-body {
            padding: 30px;
        }
        
        .client-info, .invoice-details {
            background-color: var(--color-light);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .section-title {
            color: var(--color-primary);
            margin-top: 0;
            border-bottom: 2px solid var(--color-accent);
            padding-bottom: 10px;
            font-size: 20px;
        }
        
        .products-table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
        }
        
        .products-table th {
            background-color: var(--color-primary);
            color: white;
            padding: 12px;
            text-align: left;
        }
        
        .products-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        
        .products-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .totals-table {
            width: 300px;
            margin-left: auto;
            border-collapse: collapse;
        }
        
        .totals-table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        
        .totals-table tr:last-child td {
            font-weight: bold;
            font-size: 18px;
            border-bottom: none;
        }
        
        .invoice-footer {
            background-color: var(--color-light);
            padding: 20px 30px;
            text-align: center;
            border-top: 1px solid #ddd;
        }
        
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background-color: var(--color-primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--color-secondary);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background-color: var(--color-light);
            color: var(--color-dark);
            border: 1px solid #ddd;
        }
        
        .btn-secondary:hover {
            background-color: #e9ecef;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .mb-20 {
            margin-bottom: 20px;
        }
        
        .thank-you {
            color: var(--color-primary);
            font-size: 18px;
            font-weight: 600;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="invoice-header">
            <div class="company-info">
                <!-- <img src="logo.png" alt="Logo" class="company-logo"> -->
                <h2><?php echo $empresa['nombre']; ?></h2>
                <p><?php echo $empresa['direccion']; ?></p>
                <p><?php echo $empresa['telefono']; ?> | <?php echo $empresa['email']; ?></p>
            </div>
            <div class="invoice-title">
                <h1>FACTURA</h1>
                <p><strong>N°:</strong> <?php echo $numero_factura; ?></p>
                <p><strong>Fecha:</strong> <?php echo date('d/m/Y'); ?></p>
            </div>
        </div>
        
        <div class="invoice-body">
            <div class="client-info">
                <h3 class="section-title">Datos del Cliente</h3>
                <p><strong><?php echo htmlspecialchars($user['nombre_completo']); ?></strong></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($user['telefono']); ?></p>
                <p><strong>Dirección:</strong> <?php echo htmlspecialchars($user['direccion'] ?? 'No especificada'); ?></p>
                <p><strong>Ciudad:</strong> <?php echo htmlspecialchars($user['ciudad'] ?? 'No especificada'); ?>, <?php echo htmlspecialchars($user['pais'] ?? 'No especificado'); ?></p>
            </div>
            
            <h3 class="section-title">Detalles de la Compra</h3>
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Precio Unitario</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $producto): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                        <td>$<?php echo number_format($producto['precio_unitario'], 2); ?></td>
                        <td><?php echo $producto['cantidad']; ?></td>
                        <td>$<?php echo number_format($producto['subtotal'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <table class="totals-table">
                <tr>
                    <td>Subtotal:</td>
                    <td class="text-right">$<?php echo number_format($pedido['subtotal'], 2); ?></td>
                </tr>
                <tr>
                    <td>Envío:</td>
                    <td class="text-right">$<?php echo number_format($pedido['envio'], 2); ?></td>
                </tr>
                <tr>
                    <td>IVA (13%):</td>
                    <td class="text-right">$<?php echo number_format($pedido['impuestos'], 2); ?></td>
                </tr>
                <tr>
                    <td><strong>Total:</strong></td>
                    <td class="text-right"><strong>$<?php echo number_format($pedido['total'], 2); ?></strong></td>
                </tr>
            </table>
            
            <div class="invoice-details mb-20">
                <h3 class="section-title">Información de Pago</h3>
                <p><strong>Método de pago:</strong> 
                    <?php 
                    $metodo_pago = [
                        'tarjeta' => 'Tarjeta de Crédito/Débito',
                        'transferencia' => 'Transferencia Bancaria',
                        'paypal' => 'PayPal'
                    ];
                    echo $metodo_pago[$pedido['metodo_pago']] ?? ucfirst($pedido['metodo_pago']);
                    ?>
                </p>
                <p><strong>Fecha de pago:</strong> <?php echo date('d/m/Y', strtotime($pedido['fecha_pago'])); ?></p>
                <p><strong>Estado del pedido:</strong> <?php echo ucfirst($pedido['estado']); ?></p>
            </div>
            
            <p class="thank-you text-center">¡Gracias por su compra!</p>
        </div>
        
        <div class="invoice-footer">
            <p><?php echo $empresa['nombre']; ?> - <?php echo $empresa['web']; ?></p>
            <p>RUT: <?php echo $empresa['rut']; ?></p>
        </div>
    </div>
    
    <div class="action-buttons">
        <button onclick="window.print()" class="btn btn-primary">Imprimir Factura</button>
        <a href="respaldo_factura/Factura_<?php echo $numero_factura; ?>.html" download="Factura_<?php echo $numero_factura; ?>.html" class="btn btn-secondary">Descargar Factura</a>
        <a href="../index.php" class="btn btn-secondary">Volver al Menú</a>
    </div>
</body>
</html>
<?php
$html_content = ob_get_clean();
guardarFactura($html_content, $numero_factura);
echo $html_content;
?>