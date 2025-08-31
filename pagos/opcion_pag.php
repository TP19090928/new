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

// Procesar la selección de método de pago
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['metodo_pago'])) {
    $_SESSION['metodo_pago'] = $_POST['metodo_pago'];
    header("Location: procesar_pago.php");
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selección de Método de Pago - InnovaSport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6C63FF;
            --secondary-color: #4D44DB;
            --accent-color: #FF6584;
            --light-color: #F8F9FF;
            --dark-color: #2E2E3A;
            --success-color: #4CC9A7;
            --warning-color: #FF9E66;
            --info-color: #6A8EFF;
            --error-color: #FF6B6B;
            --text-color: #4A4A68;
            --text-light: #8B8BA8;
            --bg-color: #F8F9FF;
            --card-shadow: 0 10px 30px rgba(108, 99, 255, 0.15);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --gradient: linear-gradient(135deg, #6C63FF 0%, #4D44DB 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
        }
        
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            line-height: 1.6;
        }
        
        /* Navbar */
        .navbar {
            background: white;
            color: var(--dark-color);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(77, 68, 219, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            height: 80px;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            color: var(--dark-color);
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            letter-spacing: 1px;
        }
        
        .logo i {
            margin-right: 12px;
            color: var(--primary-color);
            font-size: 2rem;
        }
        
        /* Contenedor principal */
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .page-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            margin-bottom: 2rem;
            color: var(--dark-color);
            position: relative;
            padding-bottom: 1rem;
            text-align: center;
        }
        
        .page-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }
        
        /* Resumen del pedido */
        .order-summary {
            background-color: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .summary-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
        }
        
        .summary-title i {
            margin-right: 1rem;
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
            border-bottom: 1px solid rgba(108, 99, 255, 0.1);
        }
        
        .order-item-img {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
            margin-right: 1.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        
        .order-item-info {
            flex: 1;
        }
        
        .order-item-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }
        
        .order-item-price {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .order-item-quantity {
            font-weight: 600;
            color: var(--primary-color);
            background: rgba(108, 99, 255, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .order-totals {
            border-top: 1px solid rgba(108, 99, 255, 0.1);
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
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .payment-method {
            background-color: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
            border: 2px solid transparent;
        }
        
        .payment-method:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(108, 99, 255, 0.2);
            border-color: var(--primary-color);
        }
        
        .payment-method.selected {
            border-color: var(--primary-color);
            background-color: rgba(108, 99, 255, 0.03);
        }
        
        .payment-header {
            padding: 1.5rem;
            background: var(--gradient);
            color: white;
            display: flex;
            align-items: center;
        }
        
        .payment-icon {
            width: 60px;
            height: 60px;
            background-color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            font-size: 1.8rem;
            color: var(--primary-color);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .payment-icon.paypal {
            color: #003087;
            background-color: white;
        }
        
        .payment-icon.bank {
            color: var(--success-color);
            background-color: white;
        }
        
        .payment-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            margin-bottom: 0.3rem;
        }
        
        .payment-description {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .payment-body {
            padding: 1.5rem;
        }
        
        .payment-features {
            list-style: none;
            margin-bottom: 1.5rem;
        }
        
        .payment-features li {
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            color: var(--text-color);
        }
        
        .payment-features i {
            margin-right: 0.8rem;
            color: var(--success-color);
        }
        
        .select-method-btn {
            display: block;
            width: 100%;
            padding: 0.8rem;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            box-shadow: 0 4px 12px rgba(108, 99, 255, 0.2);
        }
        
        .select-method-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(108, 99, 255, 0.3);
            background: linear-gradient(135deg, #7B73FF 0%, #5A51E0 100%);
        }
        
        /* Acciones */
        .actions {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.9rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
        }
        
        .btn-secondary {
            background-color: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        .btn-secondary:hover {
            background-color: rgba(108, 99, 255, 0.1);
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: var(--gradient);
            color: white;
            border: none;
            box-shadow: 0 4px 12px rgba(108, 99, 255, 0.2);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(108, 99, 255, 0.3);
            background: linear-gradient(135deg, #7B73FF 0%, #5A51E0 100%);
        }
        
        .btn i {
            margin-right: 0.8rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .payment-methods {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
                gap: 1rem;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="index.php" class="logo">
            <i class="fas fa-fire-alt"></i>
            <span>INNOVASPORT</span>
        </a>
    </nav>

    <div class="container">
        <h1 class="page-title">Selecciona tu Método de Pago</h1>
        
        <!-- Resumen del pedido -->
        <div class="order-summary">
            <h2 class="summary-title"><i class="fas fa-shopping-bag"></i> Resumen de tu Pedido</h2>
            
            <div class="order-items">
                <?php foreach ($carrito as $item): ?>
                <div class="order-item">
                    <img src="<?php echo htmlspecialchars($item['imagen']); ?>" alt="<?php echo htmlspecialchars($item['nombre']); ?>" class="order-item-img">
                    <div class="order-item-info">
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
        
        <!-- Métodos de pago -->
        <form method="post" id="payment-form">
            <div class="payment-methods">
                <!-- Tarjeta de crédito/débito -->
                <div class="payment-method" id="credit-card-method">
                    <div class="payment-header">
                        <div class="payment-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <div>
                            <h3 class="payment-title">Tarjeta de Crédito/Débito</h3>
                            <p class="payment-description">Pago seguro con tarjeta</p>
                        </div>
                    </div>
                    <div class="payment-body">
                        <ul class="payment-features">
                            <li><i class="fas fa-check-circle"></i> Aceptamos Visa, Mastercard y más</li>
                            <li><i class="fas fa-check-circle"></i> Pago instantáneo</li>
                            <li><i class="fas fa-check-circle"></i> Protección SSL</li>
                        </ul>
                        <button type="submit" name="metodo_pago" value="tarjeta" class="select-method-btn">
                            <i class="fas fa-credit-card"></i> Pagar con Tarjeta
                        </button>
                    </div>
                </div>
                
                <!-- PayPal -->
                <div class="payment-method" id="paypal-method">
                    <div class="payment-header">
                        <div class="payment-icon paypal">
                            <i class="fab fa-paypal"></i>
                        </div>
                        <div>
                            <h3 class="payment-title">PayPal</h3>
                            <p class="payment-description">Pago rápido y seguro</p>
                        </div>
                    </div>
                    <div class="payment-body">
                        <ul class="payment-features">
                            <li><i class="fas fa-check-circle"></i> No compartimos datos financieros</li>
                            <li><i class="fas fa-check-circle"></i> Protección al comprador</li>
                            <li><i class="fas fa-check-circle"></i> Reembolsos fáciles</li>
                        </ul>
                        <button type="submit" name="metodo_pago" value="paypal" class="select-method-btn">
                            <i class="fab fa-paypal"></i> Pagar con PayPal
                        </button>
                    </div>
                </div>
                
                <!-- Transferencia bancaria -->
                <div class="payment-method" id="bank-method">
                    <div class="payment-header">
                        <div class="payment-icon bank">
                            <i class="fas fa-university"></i>
                        </div>
                        <div>
                            <h3 class="payment-title">Transferencia Bancaria</h3>
                            <p class="payment-description">Pago directo desde tu banco</p>
                        </div>
                    </div>
                    <div class="payment-body">
                        <ul class="payment-features">
                            <li><i class="fas fa-check-circle"></i> Sin comisiones adicionales</li>
                            <li><i class="fas fa-check-circle"></i> Seguridad bancaria</li>
                            <li><i class="fas fa-check-circle"></i> Ideal para grandes compras</li>
                        </ul>
                        <button type="submit" name="metodo_pago" value="transferencia" class="select-method-btn">
                            <i class="fas fa-exchange-alt"></i> Pagar por Transferencia
                        </button>
                    </div>
                </div>
            </div>
        </form>
        
        <div class="actions">
            <a href="carrito.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver al Carrito
            </a>
        </div>
    </div>

    <script>
        // Resaltar método seleccionado
        document.querySelectorAll('.select-method-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.payment-method').forEach(method => {
                    method.classList.remove('selected');
                });
                this.closest('.payment-method').classList.add('selected');
            });
        });
    </script>
</body>
</html>