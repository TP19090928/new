<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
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

// Procesar el pago
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $metodo_pago = $_POST['metodo_pago'];
    $direccion = trim($_POST['direccion']);
    
    // Validar dirección
    if (empty($direccion)) {
        $error = "La dirección de envío es requerida";
    } else {
        // Iniciar transacción
        $conn->begin_transaction();
        
        try {
            // 1. Crear registro de pago
            $datos_pago = json_encode([
                'tarjeta' => isset($_POST['card-number']) ? substr($_POST['card-number'], -4) : null,
                'paypal_email' => $_POST['paypal-email'] ?? null,
                'banco' => $_POST['bank-name'] ?? null
            ]);
            
            $stmt = $conn->prepare("INSERT INTO pagos (usuario_id, metodo_pago, monto_total, datos_pago, estado) 
                                  VALUES (?, ?, ?, ?, 'completado')");
            $stmt->bind_param("isds", $_SESSION['user_id'], $metodo_pago, $total, $datos_pago);
            $stmt->execute();
            $pago_id = $stmt->insert_id;
            $stmt->close();
            
            // 2. Crear pedido
            $stmt = $conn->prepare("INSERT INTO pedidos (usuario_id, pago_id, direccion_envio, total) 
                                  VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iisd", $_SESSION['user_id'], $pago_id, $direccion, $total);
            $stmt->execute();
            $pedido_id = $stmt->insert_id;
            $stmt->close();
            
            // 3. Crear detalles del pedido
            foreach ($carrito as $item) {
                $stmt = $conn->prepare("INSERT INTO detalles_pedido (pedido_id, producto_id, cantidad, precio_unitario) 
                                      VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiid", $pedido_id, $item['id'], $item['cantidad'], $item['precio']);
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
            
            // Redirigir a confirmación
            header("Location: confirmacion_pago.php?pedido_id=" . $pedido_id);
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
    <title>Pago - InnovaSport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #D4B483; /* Color crema principal */
            --secondary-color: #F5E6D0; /* Crema más claro */
            --accent-color: #A38A6D; /* Color tierra para acentos */
            --dark-color: #4A3F35; /* Color oscuro para texto */
            --light-color: #FFFBF5; /* Fondo casi blanco */
            --text-color: #4A3F35; /* Color principal de texto */
            --text-light: #8B7D6B; /* Texto más claro */
            --border-color: #E0D5C3; /* Borde suave */
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --paypal-blue: #003087;
            --paypal-light: #009cde;
            --success-color: #4CAF50;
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

        .nav-icons a {
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
            display: flex;
            align-items: center;
        }

        .nav-icons a i {
            margin-right: 8px;
        }

        .nav-icons a:hover {
            color: var(--primary-color);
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

        /* Métodos de pago */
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

        .address-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            resize: vertical;
            min-height: 100px;
            font-family: 'Montserrat', sans-serif;
            transition: border 0.3s;
        }

        .address-form textarea:focus {
            outline: none;
            border-color: var(--accent-color);
        }

        .error-message {
            color: #ef4444;
            margin-top: 10px;
            font-size: 0.9rem;
        }

        /* Métodos de pago */
        .payment-methods {
            padding: 0 2rem;
        }

        .payment-method {
            margin: 1.5rem 0;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
        }

        .payment-method input[type="radio"] {
            display: none;
        }

        .payment-label {
            display: flex;
            align-items: center;
            padding: 1.2rem;
            cursor: pointer;
            transition: background 0.3s;
            position: relative;
        }

        .payment-label:hover {
            background-color: var(--secondary-color);
        }

        .method-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: var(--secondary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            color: var(--dark-color);
            font-size: 1.2rem;
        }

        .method-icon.paypal {
            background-color: var(--paypal-blue);
            color: white;
        }

        .method-icon.bank {
            background-color: var(--accent-color);
            color: white;
        }

        .method-info {
            flex: 1;
        }

        .method-info h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            margin-bottom: 0.3rem;
        }

        .method-info p {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .checkmark {
            width: 20px;
            height: 20px;
            border: 2px solid var(--border-color);
            border-radius: 50%;
            position: relative;
        }

        .payment-method input[type="radio"]:checked + .payment-label {
            background-color: var(--secondary-color);
        }

        .payment-method input[type="radio"]:checked + .payment-label .checkmark {
            border-color: var(--primary-color);
            background-color: var(--primary-color);
        }

        .payment-method input[type="radio"]:checked + .payment-label .checkmark::after {
            content: "";
            position: absolute;
            width: 10px;
            height: 10px;
            background-color: white;
            border-radius: 50%;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .payment-details {
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
            padding: 0 1.2rem;
        }

        .payment-method input[type="radio"]:checked ~ .payment-details {
            max-height: 1000px;
            padding: 0 1.2rem 1.5rem;
        }

        /* Formularios de pago */
        .form-row {
            margin-bottom: 1.2rem;
        }

        .form-row.double {
            display: flex;
            gap: 1rem;
        }

        .form-col {
            flex: 1;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            font-weight: 500;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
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
        select:focus {
            outline: none;
            border-color: var(--accent-color);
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

        /* Responsive */
        @media (max-width: 768px) {
            .checkout-container {
                flex-direction: column;
            }
            
            .form-row.double {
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
        
        <div class="nav-icons">
            <a href="carrito.php"><i class="fas fa-arrow-left"></i> Volver al Carrito</a>
        </div>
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
                    <span>$<?php echo number_format($total, 2); ?></span>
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
                <h2><i class="fas fa-credit-card"></i> Métodos de Pago</h2>
                <p>Seleccione su forma de pago preferida</p>
            </div>
            
            <!-- Dirección de envío -->
            <div class="address-section">
                <h3><i class="fas fa-truck"></i> Dirección de Envío</h3>
                <div class="address-form">
                    <textarea name="direccion" placeholder="Ingrese su dirección completa (calle, número, ciudad, departamento)" required><?php echo isset($_POST['direccion']) ? htmlspecialchars($_POST['direccion']) : ''; ?></textarea>
                    <?php if (!empty($error)): ?>
                        <div class="error-message"><?php echo $error; ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Métodos de pago -->
            <div class="payment-methods">
                <!-- Tarjeta de Crédito/Débito -->
                <div class="payment-method">
                    <input type="radio" id="credit-card" name="metodo_pago" value="tarjeta" checked>
                    <label for="credit-card" class="payment-label">
                        <div class="method-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <div class="method-info">
                            <h3>Tarjeta de Crédito/Débito</h3>
                            <p>Pago seguro con tarjeta Visa, Mastercard o American Express</p>
                        </div>
                        <div class="checkmark"></div>
                    </label>
                    
                    <div class="payment-details" id="credit-card-details">
                        <div class="card-form">
                            <div class="form-row">
                                <label for="card-number">Número de tarjeta</label>
                                <input type="text" id="card-number" name="card-number" placeholder="1234 5678 9012 3456" maxlength="19" required>
                                <i class="fas fa-credit-card card-type-icon"></i>
                            </div>
                            
                            <div class="form-row">
                                <label for="card-name">Nombre en la tarjeta</label>
                                <input type="text" id="card-name" name="card-name" placeholder="Como aparece en la tarjeta" required>
                            </div>
                            
                            <div class="form-row double">
                                <div class="form-col">
                                    <label for="card-expiry">Fecha de expiración</label>
                                    <input type="text" id="card-expiry" name="card-expiry" placeholder="MM/AA" maxlength="5" required>
                                </div>
                                <div class="form-col">
                                    <label for="card-cvv">CVV</label>
                                    <div class="cvv-input">
                                        <input type="text" id="card-cvv" name="card-cvv" placeholder="123" maxlength="3" required>
                                        <i class="fas fa-question-circle" title="Los 3 dígitos en el reverso de su tarjeta"></i>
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
                        </div>
                    </div>
                </div>
                
                <!-- PayPal -->
                <div class="payment-method">
                    <input type="radio" id="paypal" name="metodo_pago" value="paypal">
                    <label for="paypal" class="payment-label">
                        <div class="method-icon paypal">
                            <i class="fab fa-paypal"></i>
                        </div>
                        <div class="method-info">
                            <h3>PayPal</h3>
                            <p>Pague rápido y seguro con su cuenta PayPal</p>
                        </div>
                        <div class="checkmark"></div>
                    </label>
                    
                    <div class="payment-details" id="paypal-details">
                        <div class="paypal-form">
                            <div class="form-row">
                                <label for="paypal-email">Correo electrónico de PayPal</label>
                                <input type="email" id="paypal-email" name="paypal-email" placeholder="tucuenta@paypal.com" required>
                                <i class="fas fa-envelope input-icon"></i>
                            </div>
                            
                            <div class="form-row">
                                <label for="paypal-password">Contraseña de PayPal</label>
                                <div class="password-input">
                                    <input type="password" id="paypal-password" name="paypal-password" placeholder="••••••••" required>
                                    <i class="fas fa-lock input-icon"></i>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <label for="paypal-name">Nombre completo</label>
                                <input type="text" id="paypal-name" name="paypal-name" placeholder="Como aparece en su cuenta PayPal" required>
                            </div>
                            
                            <div class="paypal-note">
                                <p><i class="fas fa-info-circle"></i> Será redirigido al sitio seguro de PayPal para completar el pago</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Transferencia Bancaria -->
                <div class="payment-method">
                    <input type="radio" id="bank-transfer" name="metodo_pago" value="transferencia">
                    <label for="bank-transfer" class="payment-label">
                        <div class="method-icon bank">
                            <i class="fas fa-university"></i>
                        </div>
                        <div class="method-info">
                            <h3>Transferencia Bancaria</h3>
                            <p>Transferencia directa desde su banco</p>
                        </div>
                        <div class="checkmark"></div>
                    </label>
                    
                    <div class="payment-details" id="bank-transfer-details">
                        <div class="bank-form">
                            <div class="form-row double">
                                <div class="form-col">
                                    <label for="bank-name">Nombre del Banco</label>
                                    <input type="text" id="bank-name" name="bank-name" placeholder="Ej. Banco Nacional" required>
                                </div>
                                <div class="form-col">
                                    <label for="account-type">Tipo de Cuenta</label>
                                    <select id="account-type" name="account-type" required>
                                        <option value="">Seleccione...</option>
                                        <option value="checking">Cuenta Corriente</option>
                                        <option value="savings">Cuenta de Ahorros</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <label for="account-number">Número de Cuenta</label>
                                <input type="text" id="account-number" name="account-number" placeholder="Número completo de cuenta" required>
                            </div>
                            
                            <div class="form-row double">
                                <div class="form-col">
                                    <label for="account-holder">Titular de la Cuenta</label>
                                    <input type="text" id="account-holder" name="account-holder" placeholder="Nombre del titular" required>
                                </div>
                                <div class="form-col">
                                    <label for="transfer-amount">Monto a Transferir</label>
                                    <div class="amount-input">
                                        <span class="currency">$</span>
                                        <input type="text" id="transfer-amount" name="transfer-amount" value="<?php echo number_format($total, 2); ?>" readonly>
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
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="payment-actions">
                <a href="carrito.php" class="back-button">Volver</a>
                <button type="submit" class="pay-button">Confirmar Pago</button>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Actualizar icono de tipo de tarjeta
        const cardNumberInput = document.getElementById('card-number');
        const cardTypeIcon = document.querySelector('.card-type-icon');
        
        cardNumberInput.addEventListener('input', function(e) {
            const value = e.target.value;
            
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
        
        // Formatear número de tarjeta
        cardNumberInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '');
            if (value.length > 0) {
                value = value.match(new RegExp('.{1,4}', 'g')).join(' ');
            }
            e.target.value = value;
        });
        
        // Formatear fecha de expiración
        const expiryInput = document.getElementById('card-expiry');
        expiryInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });
        
        // Mostrar/ocultar campos según método de pago seleccionado
        const paymentMethods = document.querySelectorAll('input[name="metodo_pago"]');
        const paymentDetails = document.querySelectorAll('.payment-details');
        
        paymentMethods.forEach(method => {
            method.addEventListener('change', function() {
                // Ocultar todos los detalles
                paymentDetails.forEach(detail => {
                    detail.style.maxHeight = '0';
                    detail.style.padding = '0';
                });
                
                // Mostrar solo el seleccionado
                const detailsId = this.id + '-details';
                const detailsElement = document.getElementById(detailsId);
                if (detailsElement) {
                    detailsElement.style.maxHeight = '1000px';
                    detailsElement.style.padding = '20px';
                }
            });
        });
    });
    </script>
</body>
</html>