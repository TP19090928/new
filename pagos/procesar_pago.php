<?php
session_start();

// Verificar si el usuario está logueado y ha seleccionado un método de pago
if (!isset($_SESSION['user_id']) || !isset($_SESSION['metodo_pago'])) {
    header("Location: opcion_pag.php");
    exit();
}

// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "innovasport_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Obtener productos del carrito
$carrito = [];
$total = 0;
$stmt = $conn->prepare("SELECT p.id, p.nombre, p.precio, p.imagen, c.cantidad 
                       FROM carrito c 
                       JOIN productos p ON c.producto_id = p.id 
                       WHERE c.usuario_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $carrito[] = $row;
    $total += $row['precio'] * $row['cantidad'];
}
$stmt->close();

// Obtener información del usuario
$stmt = $conn->prepare("SELECT nombre_completo, email, telefono, direccion, ciudad, codigo_postal, pais 
                       FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$stmt->close();

// Procesar el pago cuando se envía el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validar dirección de envío
    $direccion = trim($_POST['direccion']);
    $ciudad = trim($_POST['ciudad']);
    $codigo_postal = trim($_POST['codigo_postal']);
    $pais = trim($_POST['pais']);
    
    if (empty($direccion) || empty($ciudad) || empty($codigo_postal) || empty($pais)) {
        $error = "Todos los campos de dirección son requeridos";
    } else {
        // Iniciar transacción
        $conn->begin_transaction();
        
        try {
            // 1. Crear registro de pago
            $metodo_pago = $_SESSION['metodo_pago'];
            $datos_pago = [];
            
            // Recoger datos específicos del método de pago
            switch ($metodo_pago) {
                case 'tarjeta':
                    $datos_pago = [
                        'tarjeta' => substr($_POST['card-number'], -4),
                        'titular' => $_POST['card-name'],
                        'vencimiento' => $_POST['card-expiry'],
                        'cvv' => $_POST['card-cvv']
                    ];
                    break;
                case 'paypal':
                    $datos_pago = [
                        'email' => $_POST['paypal-email']
                    ];
                    break;
                case 'transferencia':
                    $datos_pago = [
                        'banco' => $_POST['bank-name'],
                        'cuenta' => $_POST['account-type'],
                        'titular' => $_POST['account-holder']
                    ];
                    break;
            }
            
            $stmt = $conn->prepare("INSERT INTO pagos (usuario_id, metodo_pago, monto_total, datos_pago, estado) 
                                  VALUES (?, ?, ?, ?, 'completado')");
            $datos_json = json_encode($datos_pago);
            $stmt->bind_param("isds", $_SESSION['user_id'], $metodo_pago, $total, $datos_json);
            $stmt->execute();
            $pago_id = $stmt->insert_id;
            $stmt->close();
            
            // 2. Crear pedido
            $numero_pedido = 'PED-' . date('Ymd') . '-' . str_pad($pago_id, 5, '0', STR_PAD_LEFT);
            $stmt = $conn->prepare("INSERT INTO pedidos (numero_pedido, usuario_id, pago_id, direccion_envio, ciudad, codigo_postal, pais, subtotal, impuestos, total) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $impuestos = $total * 0.15; // 15% de impuestos
            $subtotal = $total - $impuestos;
            $stmt->bind_param("siissssddd", $numero_pedido, $_SESSION['user_id'], $pago_id, $direccion, $ciudad, $codigo_postal, $pais, $subtotal, $impuestos, $total);
            $stmt->execute();
            $pedido_id = $stmt->insert_id;
            $stmt->close();
            
            // 3. Crear detalles del pedido
            foreach ($carrito as $item) {
                $stmt = $conn->prepare("INSERT INTO detalles_pedido (pedido_id, producto_id, cantidad, precio_unitario, subtotal) 
                                      VALUES (?, ?, ?, ?, ?)");
                $subtotal_item = $item['precio'] * $item['cantidad'];
                $stmt->bind_param("iiidd", $pedido_id, $item['id'], $item['cantidad'], $item['precio'], $subtotal_item);
                $stmt->execute();
                $stmt->close();
                
                // Actualizar stock
                $stmt = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
                $stmt->bind_param("ii", $item['cantidad'], $item['id']);
                $stmt->execute();
                $stmt->close();
            }
            
            // 4. Vaciar carrito
            $stmt = $conn->prepare("DELETE FROM carrito WHERE usuario_id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
            
            // Confirmar transacción
            $conn->commit();
            
            // Limpiar método de pago de la sesión
            unset($_SESSION['metodo_pago']);
            
            // Redirigir a confirmación
            header("Location: confi_pag.php?pedido_id=" . $pedido_id);
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error al procesar el pago: " . $e->getMessage();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Procesar Pago - InnovaSport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4A6B57; /* Verde oscuro elegante */
            --secondary-color: #D4B483; /* Beige dorado */
            --accent-color: #A38A6D; /* Marrón claro */
            --light-color: #F5F0E6; /* Beige muy claro */
            --dark-color: #2C3E33; /* Verde más oscuro */
            --success-color: #4A6B57; /* Verde para éxito */
            --text-color: #333333;
            --text-light: #777777;
            --border-color: #E0D5C3;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            color: var(--text-color);
            background-color: var(--light-color);
            line-height: 1.6;
        }

        /* Navbar */
        .navbar {
            background-color: var(--dark-color);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: white;
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .logo i {
            margin-right: 10px;
            font-size: 1.8rem;
        }

        /* Contenedor principal */
        .checkout-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
            display: flex;
            gap: 2rem;
        }

        /* Resumen del pedido */
        .order-summary {
            flex: 1;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 2rem;
            height: fit-content;
        }

        .order-summary h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .order-summary h2 i {
            margin-right: 12px;
            color: var(--primary-color);
        }

        .order-items {
            margin-bottom: 1.5rem;
        }

        .order-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .order-item-img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 1rem;
            border: 1px solid var(--border-color);
        }

        .order-item-details {
            flex: 1;
        }

        .order-item-name {
            font-weight: 500;
            margin-bottom: 0.3rem;
        }

        .order-item-price {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .order-item-quantity {
            font-weight: 600;
            color: var(--accent-color);
        }

        .order-totals {
            border-top: 1px solid var(--border-color);
            padding-top: 1.5rem;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
            font-size: 0.95rem;
        }

        .total-row:last-child {
            font-weight: 600;
            font-size: 1.2rem;
            margin-top: 1rem;
            color: var(--dark-color);
        }

        /* Formulario de pago */
        .payment-container {
            flex: 2;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .payment-header {
            padding: 1.5rem 2rem;
            background: linear-gradient(135deg, var(--dark-color), var(--accent-color));
            color: white;
            border-radius: 12px 12px 0 0;
        }

        .payment-header h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 600;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }

        .payment-header h2 i {
            margin-right: 12px;
        }

        .payment-header p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Dirección de envío */
        .address-section {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border-color);
        }

        .address-section h3 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 1rem;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
        }

        .address-section h3 i {
            margin-right: 10px;
            color: var(--primary-color);
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark-color);
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-family: 'Montserrat', sans-serif;
            transition: border 0.3s;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        .form-row {
            display: flex;
            gap: 1rem;
        }

        .form-col {
            flex: 1;
        }

        /* Métodos de pago */
        .payment-method-section {
            padding: 1.5rem 2rem;
        }

        .payment-method-info {
            background-color: var(--light-color);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }

        .payment-method-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            font-size: 1.5rem;
            color: var(--primary-color);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .payment-method-icon.paypal {
            color: #003087;
        }

        .payment-method-icon.bank {
            color: #4CAF50;
        }

        .payment-method-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            margin-bottom: 0.3rem;
        }

        .payment-method-description {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        /* Formularios de pago específicos */
        .payment-details {
            background-color: var(--light-color);
            padding: 1.5rem;
            border-radius: 8px;
        }

        .cvv-input, .password-input {
            position: relative;
        }

        .cvv-input i, .password-input i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            cursor: help;
        }

        .accepted-cards {
            display: flex;
            align-items: center;
            margin-top: 1.5rem;
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .accepted-cards span {
            margin-right: 10px;
        }

        .card-brands {
            display: flex;
            gap: 10px;
        }

        .card-brands i {
            font-size: 1.8rem;
            color: var(--text-light);
        }

        .paypal-note, .bank-note {
            background-color: var(--secondary-color);
            padding: 1rem;
            border-radius: 6px;
            margin-top: 1.5rem;
            font-size: 0.9rem;
        }

        .paypal-note i, .bank-note i {
            margin-right: 8px;
            color: var(--accent-color);
        }

        .bank-info {
            background-color: var(--secondary-color);
            padding: 1rem;
            border-radius: 6px;
            margin-top: 1.5rem;
        }

        .bank-info h4 {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .bank-info h4 i {
            margin-right: 8px;
            color: var(--accent-color);
        }

        .info-item {
            display: flex;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .info-label {
            font-weight: 500;
            min-width: 100px;
        }

        /* Acciones de pago */
        .payment-actions {
            display: flex;
            justify-content: space-between;
            padding: 1.5rem 2rem;
            border-top: 1px solid var(--border-color);
        }

        .back-button, .pay-button {
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        .back-button {
            background-color: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-color);
            text-decoration: none;
        }

        .back-button:hover {
            background-color: #f5f5f5;
        }

        .pay-button {
            background-color: var(--dark-color);
            color: white;
            border: none;
        }

        .pay-button:hover {
            background-color: var(--accent-color);
            transform: translateY(-2px);
        }

        /* Error */
        .error-message {
            color: #ef4444;
            background-color: #fee2e2;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .checkout-container {
                flex-direction: column;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .payment-actions {
                flex-direction: column-reverse;
                gap: 1rem;
            }
            
            .back-button, .pay-button {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="index.php" class="logo">
            <i class="fas fa-running"></i>
            <span>InnovaSport</span>
        </a>
    </nav>

    <div class="checkout-container">
        <!-- Resumen del pedido -->
        <div class="order-summary">
            <h2><i class="fas fa-shopping-bag"></i> Resumen del Pedido</h2>
            
            <div class="order-items">
                <?php foreach ($carrito as $item): ?>
                <div class="order-item">
                    <img src="<?php echo htmlspecialchars($item['imagen']); ?>" alt="<?php echo htmlspecialchars($item['nombre']); ?>" class="order-item-img">
                    <div class="order-item-details">
                        <div class="order-item-name"><?php echo htmlspecialchars($item['nombre']); ?></div>
                        <div class="order-item-price">$<?php echo number_format($item['precio'], 2); ?> c/u</div>
                    </div>
                    <div class="order-item-quantity">x<?php echo $item['cantidad']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="order-totals">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>$<?php echo number_format($total * 0.85, 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Impuestos (15%):</span>
                    <span>$<?php echo number_format($total * 0.15, 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Envío:</span>
                    <span>$0.00</span>
                </div>
                <div class="total-row">
                    <span>Total:</span>
                    <span>$<?php echo number_format($total, 2); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Formulario de pago -->
        <form method="post" class="payment-container">
            <div class="payment-header">
                <h2><i class="fas fa-<?php 
                    switch($_SESSION['metodo_pago']) {
                        case 'tarjeta': echo 'credit-card'; break;
                        case 'paypal': echo 'paypal'; break;
                        case 'transferencia': echo 'university'; break;
                    }
                ?>"></i> 
                <?php 
                    switch($_SESSION['metodo_pago']) {
                        case 'tarjeta': echo 'Pago con Tarjeta'; break;
                        case 'paypal': echo 'Pago con PayPal'; break;
                        case 'transferencia': echo 'Transferencia Bancaria'; break;
                    }
                ?>
                </h2>
                <p>Complete los detalles para finalizar su compra</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Dirección de envío -->
            <div class="address-section">
                <h3><i class="fas fa-truck"></i> Dirección de Envío</h3>
                
                <div class="form-group">
                    <label for="direccion">Dirección Completa</label>
                    <textarea id="direccion" name="direccion" required><?php echo htmlspecialchars($usuario['direccion'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="ciudad">Ciudad</label>
                            <input type="text" id="ciudad" name="ciudad" value="<?php echo htmlspecialchars($usuario['ciudad'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="codigo_postal">Código Postal</label>
                            <input type="text" id="codigo_postal" name="codigo_postal" value="<?php echo htmlspecialchars($usuario['codigo_postal'] ?? ''); ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="pais">País</label>
                    <input type="text" id="pais" name="pais" value="<?php echo htmlspecialchars($usuario['pais'] ?? ''); ?>" required>
                </div>
            </div>
            
            <!-- Detalles del método de pago -->
            <div class="payment-method-section">
                <div class="payment-method-info">
                    <div class="payment-method-icon <?php echo $_SESSION['metodo_pago']; ?>">
                        <i class="fas fa-<?php 
                            switch($_SESSION['metodo_pago']) {
                                case 'tarjeta': echo 'credit-card'; break;
                                case 'paypal': echo 'paypal'; break;
                                case 'transferencia': echo 'university'; break;
                            }
                        ?>"></i>
                    </div>
                    <div>
                        <h3 class="payment-method-title">
                            <?php 
                                switch($_SESSION['metodo_pago']) {
                                    case 'tarjeta': echo 'Tarjeta de Crédito/Débito'; break;
                                    case 'paypal': echo 'PayPal'; break;
                                    case 'transferencia': echo 'Transferencia Bancaria'; break;
                                }
                            ?>
                        </h3>
                        <p class="payment-method-description">
                            <?php 
                                switch($_SESSION['metodo_pago']) {
                                    case 'tarjeta': echo 'Pago seguro con tarjeta'; break;
                                    case 'paypal': echo 'Pago rápido y seguro con PayPal'; break;
                                    case 'transferencia': echo 'Pago directo desde tu banco'; break;
                                }
                            ?>
                        </p>
                    </div>
                </div>
                
                <div class="payment-details">
                    <?php if ($_SESSION['metodo_pago'] == 'tarjeta'): ?>
                        <!-- Formulario para tarjeta -->
                        <div class="form-group">
                            <label for="card-number">Número de tarjeta</label>
                            <input type="text" id="card-number" name="card-number" placeholder="1234 5678 9012 3456" maxlength="19" required>
                            <i class="fas fa-credit-card card-type-icon"></i>
                        </div>
                        
                        <div class="form-group">
                            <label for="card-name">Nombre en la tarjeta</label>
                            <input type="text" id="card-name" name="card-name" placeholder="Como aparece en la tarjeta" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="card-expiry">Fecha de expiración</label>
                                    <input type="text" id="card-expiry" name="card-expiry" placeholder="MM/AA" maxlength="5" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="card-cvv">CVV</label>
                                    <div class="cvv-input">
                                        <input type="text" id="card-cvv" name="card-cvv" placeholder="123" maxlength="3" required>
                                        <i class="fas fa-question-circle" title="Los 3 dígitos en el reverso de su tarjeta"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accepted-cards">
                            <span>Tarjetas aceptadas:</span>
                            <div class="card-brands">
                                <i class="fab fa-cc-visa"></i>
                                <i class="fab fa-cc-mastercard"></i>
                                <i class="fab fa-cc-amex"></i>
                                <i class="fab fa-cc-discover"></i>
                            </div>
                        </div>
                        
                    <?php elseif ($_SESSION['metodo_pago'] == 'paypal'): ?>
                        <!-- Formulario para PayPal -->
                        <div class="form-group">
                            <label for="paypal-email">Correo electrónico de PayPal</label>
                            <input type="email" id="paypal-email" name="paypal-email" placeholder="tucuenta@paypal.com" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="paypal-password">Contraseña de PayPal</label>
                            <div class="password-input">
                                <input type="password" id="paypal-password" name="paypal-password" placeholder="••••••••" required>
                                <i class="fas fa-lock"></i>
                            </div>
                        </div>
                        
                        <div class="paypal-note">
                            <p><i class="fas fa-info-circle"></i> Será redirigido al sitio seguro de PayPal para completar el pago</p>
                        </div>
                        
                    <?php elseif ($_SESSION['metodo_pago'] == 'transferencia'): ?>
                        <!-- Formulario para transferencia bancaria -->
                        <div class="form-group">
                            <label for="bank-name">Nombre del Banco</label>
                            <input type="text" id="bank-name" name="bank-name" placeholder="Ej. Banco Nacional" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="account-type">Tipo de Cuenta</label>
                                    <select id="account-type" name="account-type" required>
                                        <option value="">Seleccione...</option>
                                        <option value="checking">Cuenta Corriente</option>
                                        <option value="savings">Cuenta de Ahorros</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="account-holder">Titular de la Cuenta</label>
                                    <input type="text" id="account-holder" name="account-holder" placeholder="Nombre del titular" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bank-info">
                            <h4><i class="fas fa-info-circle"></i> Datos de Nuestra Cuenta Bancaria</h4>
                            <div class="info-item">
                                <span class="info-label">Banco:</span>
                                <span class="info-value">Banco Ejemplo S.A.</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Cuenta:</span>
                                <span class="info-value">ES12 3456 7890 1234 5678 9012</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Titular:</span>
                                <span class="info-value">InnovaSport S.L.</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Concepto:</span>
                                <span class="info-value">Número de pedido</span>
                            </div>
                        </div>
                        
                        <div class="bank-note">
                            <p><i class="fas fa-clock"></i> El envío se procesará en un plazo de 24-48 horas después de confirmarse la transferencia.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="payment-actions">
                <a href="opcion_pag.php" class="back-button"><i class="fas fa-arrow-left"></i> Cambiar Método</a>
                <button type="submit" class="pay-button"><i class="fas fa-check-circle"></i> Confirmar Pago</button>
            </div>
        </form>
    </div>

    <script>
        // Formatear número de tarjeta
        document.getElementById('card-number')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '');
            if (value.length > 0) {
                value = value.match(new RegExp('.{1,4}', 'g')).join(' ');
            }
            e.target.value = value;
        });
        
        // Formatear fecha de expiración
        document.getElementById('card-expiry')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });
        
        // Actualizar icono de tipo de tarjeta
        document.getElementById('card-number')?.addEventListener('input', function(e) {
            const value = e.target.value;
            const cardTypeIcon = document.querySelector('.card-type-icon');
            
            if (!cardTypeIcon) return;
            
            // Limpiar clases existentes
            cardTypeIcon.className = 'fas card-type-icon';
            
            // Detectar tipo de tarjeta (ejemplo básico)
            if (/^4/.test(value)) {
                cardTypeIcon.classList.add('fa-cc-visa');
            } else if (/^5[1-5]/.test(value)) {
                cardTypeIcon.classList.add('fa-cc-mastercard');
            } else if (/^3[47]/.test(value)) {
                cardTypeIcon.classList.add('fa-cc-amex');
            } else if (/^6(?:011|5)/.test(value)) {
                cardTypeIcon.classList.add('fa-cc-discover');
            } else {
                cardTypeIcon.classList.add('fa-credit-card');
            }
        });
    </script>
</body>
</html>