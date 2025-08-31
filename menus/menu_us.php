<?php
session_start();

// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "innovasport_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Obtener información del usuario
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT nombre_completo, email, rol, activo FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Manejar acciones del carrito
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['agregar_carrito'])) {
        $producto_id = $_POST['producto_id'];
        $cantidad = $_POST['cantidad'] ?? 1;
        
        // Verificar si el producto ya está en el carrito
        $stmt = $conn->prepare("SELECT id, cantidad FROM carrito WHERE usuario_id = ? AND producto_id = ?");
        $stmt->bind_param("ii", $user_id, $producto_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $item = $result->fetch_assoc();
            $nueva_cantidad = $item['cantidad'] + $cantidad;
            $stmt = $conn->prepare("UPDATE carrito SET cantidad = ? WHERE id = ?");
            $stmt->bind_param("ii", $nueva_cantidad, $item['id']);
        } else {
            $stmt = $conn->prepare("INSERT INTO carrito (usuario_id, producto_id, cantidad) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $user_id, $producto_id, $cantidad);
        }
        $stmt->execute();
        $stmt->close();
        
        // Redirigir para evitar reenvío del formulario
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
    
    if (isset($_POST['eliminar_item'])) {
        $item_id = $_POST['item_id'];
        $stmt = $conn->prepare("DELETE FROM carrito WHERE id = ? AND usuario_id = ?");
        $stmt->bind_param("ii", $item_id, $user_id);
        $stmt->execute();
        $stmt->close();
        
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
    
    if (isset($_POST['actualizar_cantidad'])) {
        $item_id = $_POST['item_id'];
        $nueva_cantidad = $_POST['cantidad'];
        
        if ($nueva_cantidad > 0) {
            $stmt = $conn->prepare("UPDATE carrito SET cantidad = ? WHERE id = ? AND usuario_id = ?");
            $stmt->bind_param("iii", $nueva_cantidad, $item_id, $user_id);
            $stmt->execute();
            $stmt->close();
        } else {
            // Si la cantidad es 0, eliminar el item
            $stmt = $conn->prepare("DELETE FROM carrito WHERE id = ? AND usuario_id = ?");
            $stmt->bind_param("ii", $item_id, $user_id);
            $stmt->execute();
            $stmt->close();
        }
        
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Obtener categorías para los filtros
$categorias_query = "SELECT DISTINCT categoria FROM productos";
$categorias_result = $conn->query($categorias_query);
$categorias = $categorias_result->fetch_all(MYSQLI_ASSOC);

// Obtener productos (filtrados por categoría si se seleccionó)
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$query = "SELECT * FROM productos";
if (!empty($categoria_filtro)) {
    $query .= " WHERE categoria = '" . $conn->real_escape_string($categoria_filtro) . "'";
}
$result = $conn->query($query);
$productos = $result->fetch_all(MYSQLI_ASSOC);

// Obtener carrito del usuario
$stmt = $conn->prepare("SELECT c.id, c.cantidad, p.nombre, p.precio, p.imagen, p.id as producto_id 
                        FROM carrito c 
                        JOIN productos p ON c.producto_id = p.id 
                        WHERE c.usuario_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$carrito_result = $stmt->get_result();
$carrito_items = $carrito_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calcular total del carrito
$total_carrito = 0;
foreach ($carrito_items as $item) {
    $total_carrito += $item['precio'] * $item['cantidad'];
}

// Cerrar sesión
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Desactivar cuenta
if (isset($_GET['deactivate'])) {
    $stmt = $conn->prepare("UPDATE usuarios SET activo = 0 WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    session_destroy();
    header("Location: login.php?account_deactivated=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InnovaSport - Tienda Deportiva Premium</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --info-color: #2196f3;
            --error-color: #f44336;
            --text-color: #2b2d42;
            --text-light: #8d99ae;
            --bg-color: #f8f9fa;
            --card-shadow: 0 10px 20px rgba(67, 97, 238, 0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --gradient: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        /* Navbar */
        .navbar {
            background: var(--gradient);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(58, 12, 163, 0.2);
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
            color: white;
            text-decoration: none;
            font-family: 'Barlow Condensed', sans-serif;
            letter-spacing: 1px;
        }
        
        .logo i {
            margin-right: 12px;
            color: var(--accent-color);
            font-size: 2rem;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .nav-icons {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        
        .nav-icons a {
            color: white;
            font-size: 1.4rem;
            position: relative;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .nav-icons a:hover {
            color: var(--accent-color);
            transform: translateY(-3px);
        }
        
        .cart-count {
            position: absolute;
            top: -10px;
            right: -12px;
            background-color: var(--accent-color);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            font-size: 0.8rem;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            animation: bounce 1s infinite alternate;
        }
        
        @keyframes bounce {
            from { transform: translateY(0); }
            to { transform: translateY(-5px); }
        }
        
        /* Menú Hamburguesa */
        .menu-toggle {
            display: none;
            cursor: pointer;
            font-size: 1.8rem;
            color: white;
            transition: var(--transition);
        }
        
        .menu-toggle:hover {
            color: var(--accent-color);
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100vh;
            background-color: white;
            box-shadow: -5px 0 30px rgba(0, 0, 0, 0.15);
            transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1001;
            padding: 2rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        
        .sidebar.active {
            right: 0;
        }
        
        .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid rgba(67, 97, 238, 0.1);
        }
        
        .sidebar-header h3 {
            font-size: 1.5rem;
            color: var(--primary-color);
            font-weight: 700;
            letter-spacing: 1px;
            position: relative;
        }
        
        .sidebar-header h3::after {
            content: '';
            position: absolute;
            bottom: -1.5rem;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }
        
        .sidebar-close {
            cursor: pointer;
            font-size: 1.8rem;
            color: var(--text-light);
            transition: var(--transition);
        }
        
        .sidebar-close:hover {
            color: var(--accent-color);
            transform: rotate(90deg);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            margin-bottom: 3rem;
            padding: 1.5rem;
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1) 0%, rgba(76, 201, 240, 0.1) 100%);
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
        }
        
        .user-profile::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--gradient);
        }
        
        .user-avatar {
            width: 70px;
            height: 70px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 2rem;
            font-weight: bold;
            margin-right: 1.5rem;
            flex-shrink: 0;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .user-info h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
            font-weight: 600;
        }
        
        .user-info p {
            font-size: 0.9rem;
            color: var(--text-light);
            display: flex;
            align-items: center;
        }
        
        .user-info p i {
            margin-right: 5px;
            color: var(--primary-color);
        }
        
        .sidebar-menu {
            list-style: none;
            margin-bottom: 3rem;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.8rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: var(--text-color);
            text-decoration: none;
            border-radius: 12px;
            transition: var(--transition);
            font-size: 1rem;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }
        
        .sidebar-menu a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(67, 97, 238, 0.1), transparent);
            transition: 0.5s;
        }
        
        .sidebar-menu a:hover::before {
            left: 100%;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: rgba(67, 97, 238, 0.05);
            color: var(--primary-color);
            transform: translateX(5px);
        }
        
        .sidebar-menu i {
            margin-right: 1.2rem;
            width: 24px;
            text-align: center;
            font-size: 1.3rem;
            color: var(--primary-color);
        }
        
        .sidebar-menu .badge {
            margin-left: auto;
            background-color: var(--accent-color);
            color: white;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .account-actions {
            margin-top: auto;
            padding-top: 1.5rem;
            border-top: 2px solid rgba(67, 97, 238, 0.1);
        }
        
        .logout-btn, .deactivate-btn {
            display: flex;
            align-items: center;
            width: 100%;
            padding: 1rem 1.5rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 0.8rem;
        }
        
        .logout-btn {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
        }
        
        .logout-btn:hover {
            background-color: rgba(67, 97, 238, 0.2);
            transform: translateX(5px);
        }
        
        .deactivate-btn {
            background-color: rgba(244, 67, 54, 0.1);
            color: var(--error-color);
        }
        
        .deactivate-btn:hover {
            background-color: rgba(244, 67, 54, 0.2);
            transform: translateX(5px);
        }
        
        .account-actions i {
            margin-right: 1.2rem;
            font-size: 1.3rem;
        }
        
        /* Carrito Sidebar */
        .cart-sidebar {
            position: fixed;
            top: 0;
            right: -450px;
            width: 450px;
            height: 100vh;
            background-color: white;
            box-shadow: -5px 0 30px rgba(0, 0, 0, 0.15);
            transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1001;
            padding: 2rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        
        .cart-sidebar.active {
            right: 0;
        }
        
        .cart-empty {
            text-align: center;
            padding: 3rem 0;
            color: var(--text-light);
        }
        
        .cart-empty i {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }
        
        .cart-empty h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--dark-color);
        }
        
        .cart-empty p {
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }
        
        .cart-empty .btn {
            display: inline-block;
            padding: 0.9rem 2rem;
            background: var(--gradient);
            color: white;
            border-radius: 50px;
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .cart-empty .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.4);
        }
        
        .cart-item {
            display: flex;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid rgba(67, 97, 238, 0.1);
            position: relative;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-img {
            width: 100px;
            height: 100px;
            background-color: #f5f5f5;
            border-radius: 12px;
            margin-right: 1.5rem;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .cart-item-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .cart-item:hover .cart-item-img img {
            transform: scale(1.1);
        }
        
        .cart-item-info {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .cart-item-title {
            font-size: 1.05rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .cart-item-price {
            font-weight: 700;
            margin-bottom: 0.8rem;
            color: var(--primary-color);
            font-size: 1.1rem;
        }
        
        .cart-item-quantity {
            display: flex;
            align-items: center;
            margin-top: auto;
        }
        
        .quantity-btn {
            width: 32px;
            height: 32px;
            border: 2px solid #ddd;
            background-color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            font-weight: bold;
        }
        
        .quantity-btn:hover {
            background-color: var(--light-color);
        }
        
        .quantity-btn.minus {
            border-color: var(--error-color);
            color: var(--error-color);
        }
        
        .quantity-btn.plus {
            border-color: var(--success-color);
            color: var(--success-color);
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            margin: 0 0.8rem;
            padding: 0.5rem;
            border: 2px solid #eee;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .remove-item {
            color: var(--error-color);
            cursor: pointer;
            font-size: 0.9rem;
            margin-top: 0.8rem;
            display: inline-flex;
            align-items: center;
            transition: var(--transition);
            background: none;
            border: none;
            padding: 0;
            font-weight: 500;
        }
        
        .remove-item i {
            margin-right: 0.5rem;
            font-size: 1rem;
        }
        
        .remove-item:hover {
            color: #d32f2f;
            transform: translateX(3px);
        }
        
        .cart-summary {
            margin-top: auto;
            padding-top: 2rem;
            border-top: 2px solid rgba(67, 97, 238, 0.1);
        }
        
        .cart-subtotal, .cart-shipping, .cart-total {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-size: 1rem;
        }
        
        .cart-subtotal span:last-child, 
        .cart-shipping span:last-child {
            font-weight: 600;
        }
        
        .cart-total {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 2rem 0;
        }
        
        .checkout-btn {
            display: block;
            width: 100%;
            padding: 1.2rem;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            margin-top: 1.5rem;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            text-decoration: none;
            box-shadow: 0 5px 20px rgba(67, 97, 238, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .checkout-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }
        
        .checkout-btn:hover::before {
            left: 100%;
        }
        
        .checkout-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }
        
        .checkout-btn:active {
            transform: translateY(0);
        }
        
        /* Overlay */
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            backdrop-filter: blur(5px);
        }
        
        .overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        /* Contenido Principal */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }
        
        .section-title {
            margin-bottom: 3rem;
            font-size: 2.2rem;
            color: var(--primary-color);
            position: relative;
            padding-bottom: 1rem;
            font-weight: 700;
            letter-spacing: 1px;
            font-family: 'Barlow Condensed', sans-serif;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 80px;
            height: 6px;
            background: var(--gradient);
            border-radius: 3px;
        }
        
        /* Filtros */
        .filters-section {
            margin-bottom: 3rem;
            background-color: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
        }
        
        .filters-title {
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            font-weight: 600;
        }
        
        .filters-title i {
            margin-right: 1rem;
            color: var(--primary-color);
            font-size: 1.6rem;
        }
        
        .category-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .category-filter {
            padding: 0.8rem 1.5rem;
            background-color: var(--light-color);
            border-radius: 50px;
            color: var(--text-color);
            text-decoration: none;
            font-size: 1rem;
            transition: var(--transition);
            border: 2px solid #eee;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        
        .category-filter i {
            margin-right: 0.5rem;
            font-size: 1.1rem;
        }
        
        .category-filter:hover, .category-filter.active {
            background: var(--gradient);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.2);
        }
        
        .category-filter.active {
            font-weight: 600;
        }
        
        /* Productos */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .product-card {
            background-color: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            position: relative;
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(67, 97, 238, 0.15);
        }
        
        .product-image {
            height: 250px;
            background-color: #f5f5f5;
            overflow: hidden;
            position: relative;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.1);
        }
        
        .product-badge {
            position: absolute;
            top: 1.5rem;
            left: 1.5rem;
            background: var(--gradient);
            color: white;
            padding: 0.5rem 1.2rem;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 600;
            z-index: 1;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .product-actions-top {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            opacity: 0;
            transition: var(--transition);
            transform: translateY(10px);
        }
        
        .product-card:hover .product-actions-top {
            opacity: 1;
            transform: translateY(0);
        }
        
        .wishlist-btn, .quickview-btn {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background-color: white;
            color: var(--text-color);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
        }
        
        .wishlist-btn:hover {
            color: var(--error-color);
            background-color: #FFEBEE;
            transform: rotate(10deg);
        }
        
        .quickview-btn:hover {
            color: var(--info-color);
            background-color: #E3F2FD;
            transform: rotate(10deg);
        }
        
        .product-info {
            padding: 1.5rem;
        }
        
        .product-title {
            font-size: 1.1rem;
            margin-bottom: 0.8rem;
            color: var(--dark-color);
            font-weight: 600;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-category {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-bottom: 1rem;
            display: inline-flex;
            align-items: center;
            background-color: var(--light-color);
            padding: 0.5rem 1rem;
            border-radius: 30px;
        }
        
        .product-category i {
            margin-right: 0.5rem;
            color: var(--primary-color);
        }
        
        .product-rating {
            color: var(--warning-color);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
        }
        
        .product-rating span {
            color: var(--text-light);
            margin-left: 0.8rem;
            font-size: 0.9rem;
        }
        
        .product-price {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            gap: 1rem;
        }
        
        .current-price {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .old-price {
            font-size: 1rem;
            color: var(--text-light);
            text-decoration: line-through;
        }
        
        .discount {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--success-color);
            background-color: #E8F5E9;
            padding: 0.3rem 0.8rem;
            border-radius: 30px;
        }
        
        .product-actions {
            display: flex;
            gap: 1rem;
        }
        
        .add-to-cart, .buy-now {
            padding: 0.9rem;
            border: none;
            border-radius: 10px;
            font-size: 0.95rem;
            cursor: pointer;
            transition: var(--transition);
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            font-weight: 600;
        }
        
        .add-to-cart {
            background: var(--gradient);
            color: white;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.2);
        }
        
        .add-to-cart:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }
        
        .buy-now {
            background-color: var(--accent-color);
            color: white;
            box-shadow: 0 5px 15px rgba(76, 201, 240, 0.2);
        }
        
        .buy-now:hover {
            background-color: #00b4d8;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(76, 201, 240, 0.3);
        }
        
        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.6s ease forwards;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
            
            .cart-sidebar {
                width: 400px;
            }
        }
        
        @media (max-width: 992px) {
            .navbar {
                padding: 1rem 1.5rem;
            }
            
            .logo {
                font-size: 1.6rem;
            }
            
            .logo i {
                font-size: 1.8rem;
            }
            
            .nav-icons {
                gap: 1.5rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .sidebar, .cart-sidebar {
                width: 380px;
            }
        }
        
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
                height: 70px;
            }
            
            .menu-toggle {
                display: block;
                order: -1;
                margin-right: 1.2rem;
            }
            
            .logo {
                font-size: 1.4rem;
            }
            
            .logo i {
                font-size: 1.6rem;
            }
            
            .nav-icons {
                gap: 1.2rem;
            }
            
            .nav-icons a {
                font-size: 1.3rem;
            }
            
            .sidebar, .cart-sidebar {
                width: 350px;
                padding: 1.5rem;
            }
            
            .section-title {
                font-size: 1.8rem;
                margin-bottom: 2rem;
            }
            
            .filters-section {
                padding: 1.5rem;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
                gap: 1.5rem;
            }
        }
        
        @media (max-width: 576px) {
            .container {
                padding: 2rem 1rem;
            }
            
            .section-title {
                font-size: 1.6rem;
                margin-bottom: 1.5rem;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .sidebar, .cart-sidebar {
                width: 100%;
                max-width: 100%;
                right: -100%;
            }
            
            .cart-item {
                flex-direction: column;
            }
            
            .cart-item-img {
                width: 100%;
                height: 180px;
                margin-bottom: 1.5rem;
            }
            
            .filters-section {
                padding: 1.2rem;
            }
            
            .category-filters {
                justify-content: center;
            }
            
            .category-filter {
                padding: 0.7rem 1.2rem;
                font-size: 0.9rem;
            }
            
            .product-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="#" class="logo">
            <i class="fas fa-fire-alt"></i>
            <span>INNOVASPORT</span>
        </a>
        
        <div class="nav-icons">
            <a href="#" class="cart-icon" id="cart-toggle">
                <i class="fas fa-shopping-bag"></i>
                <span class="cart-count"><?php echo count($carrito_items); ?></span>
            </a>
            <a href="#" id="menu-toggle">
                <i class="fas fa-user-circle"></i>
            </a>
        </div>
    </nav>
    
    <!-- Sidebar Menu -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3>MI PERFIL</h3>
            <span class="sidebar-close" id="sidebar-close">&times;</span>
        </div>
        
        <div class="user-profile">
            <div class="user-avatar">
                <?php echo strtoupper(substr($user['nombre_completo'], 0, 1)); ?>
            </div>
            <div class="user-info">
                <h3><?php echo htmlspecialchars($user['nombre_completo']); ?></h3>
                <p><i class="fas fa-crown"></i> <?php echo ucfirst(htmlspecialchars($user['rol'])); ?></p>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="#" class="active"><i class="fas fa-user-edit"></i> Editar Perfil</a></li>
            <li><a href="#"><i class="fas fa-box-open"></i> Mis Pedidos <span class="badge">3</span></a></li>
            <li><a href="#"><i class="fas fa-heart"></i> Favoritos <span class="badge">5</span></a></li>
            <li><a href="#"><i class="fas fa-map-marked-alt"></i> Direcciones</a></li>
            <li><a href="#"><i class="fas fa-credit-card"></i> Métodos de Pago</a></li>
            <li><a href="#"><i class="fas fa-bell"></i> Notificaciones <span class="badge">2</span></a></li>
            <li><a href="#"><i class="fas fa-cog"></i> Configuración</a></li>
            <li><a href="#"><i class="fas fa-question-circle"></i> Ayuda</a></li>
        </ul>
        
        <div class="account-actions">
            <form method="get" action="">
                <button type="submit" name="logout" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </button>
                <button type="submit" name="deactivate" class="deactivate-btn" onclick="return confirm('¿Estás seguro de que deseas desactivar tu cuenta?');">
                    <i class="fas fa-user-slash"></i> Desactivar Cuenta
                </button>
            </form>
        </div>
    </div>
    
    <!-- Carrito Sidebar -->
    <div class="cart-sidebar" id="cart-sidebar">
        <div class="sidebar-header">
            <h3>MI CARRITO</h3>
            <span class="sidebar-close" id="cart-close">&times;</span>
        </div>
        
        <div class="cart-items">
            <?php if (empty($carrito_items)): ?>
                <div class="cart-empty">
                    <i class="fas fa-shopping-basket"></i>
                    <h3>¡Tu carrito está vacío!</h3>
                    <p>Explora nuestros productos y encuentra lo que necesitas</p>
                    <a href="#" class="btn" id="continue-shopping">Comenzar a Comprar</a>
                </div>
            <?php else: ?>
                <?php foreach ($carrito_items as $item): ?>
                    <form method="post" class="cart-item-form">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <div class="cart-item">
                            <div class="cart-item-img">
                                <img src="<?php echo htmlspecialchars($item['imagen'] ?? 'https://via.placeholder.com/300'); ?>" alt="<?php echo htmlspecialchars($item['nombre']); ?>">
                            </div>
                            <div class="cart-item-info">
                                <h4 class="cart-item-title"><?php echo htmlspecialchars($item['nombre']); ?></h4>
                                <div class="cart-item-price">$<?php echo number_format($item['precio'], 2); ?></div>
                                
                                <div class="cart-item-quantity">
                                    <button type="button" class="quantity-btn minus">-</button>
                                    <input type="number" name="cantidad" class="quantity-input" value="<?php echo $item['cantidad']; ?>" min="1">
                                    <button type="button" class="quantity-btn plus">+</button>
                                </div>
                                <button type="submit" name="actualizar_cantidad" class="update-quantity-btn" style="display:none;"></button>
                                <button type="submit" name="eliminar_item" class="remove-item">
                                    <i class="fas fa-trash"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endforeach; ?>
                
                <div class="cart-summary">
                    <div class="cart-subtotal">
                        <span>Subtotal</span>
                        <span>$<?php echo number_format($total_carrito, 2); ?></span>
                    </div>
                    <div class="cart-shipping">
                        <span>Envío</span>
                        <span>Gratis</span>
                    </div>
                    <div class="cart-total">
                        <span>Total</span>
                        <span>$<?php echo number_format($total_carrito, 2); ?></span>
                    </div>
                    
                    <a href="../pagos/opcion_pag.php" class="checkout-btn">
                        <i class="fas fa-credit-card"></i> Proceder al Pago
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Overlay -->
    <div class="overlay" id="overlay"></div>
    
    <!-- Contenido Principal -->
    <div class="container">
        <h1 class="section-title">NUESTROS PRODUCTOS</h1>
        
        <!-- Filtros por categoría -->
        <div class="filters-section">
            <h2 class="filters-title"><i class="fas fa-filter"></i> FILTRAR POR CATEGORÍA</h2>
            <div class="category-filters">
                <a href="?" class="category-filter <?php echo empty($categoria_filtro) ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> Todos
                </a>
                <?php foreach ($categorias as $categoria): ?>
                    <a href="?categoria=<?php echo urlencode($categoria['categoria']); ?>" 
                       class="category-filter <?php echo $categoria_filtro == $categoria['categoria'] ? 'active' : ''; ?>">
                        <i class="fas fa-<?php 
                            switch(strtolower($categoria['categoria'])) {
                                case 'running': echo 'running'; break;
                                case 'fútbol': echo 'futbol'; break;
                                case 'baloncesto': echo 'basketball-ball'; break;
                                case 'tenis': echo 'table-tennis'; break;
                                case 'natación': echo 'swimmer'; break;
                                case 'gimnasio': echo 'dumbbell'; break;
                                case 'ciclismo': echo 'bicycle'; break;
                                default: echo 'tag';
                            }
                        ?>"></i>
                        <?php echo htmlspecialchars($categoria['categoria']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="products-grid">
            <?php foreach ($productos as $producto): ?>
                <div class="product-card fade-in">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($producto['imagen'] ?? 'https://via.placeholder.com/300'); ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
                        <span class="product-badge">DESTACADO</span>
                        
                        <div class="product-actions-top">
                            <button class="wishlist-btn" title="Añadir a favoritos">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="quickview-btn" title="Vista rápida">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title"><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                        <span class="product-category">
                            <i class="fas fa-<?php 
                                switch(strtolower($producto['categoria'])) {
                                    case 'running': echo 'running'; break;
                                    case 'fútbol': echo 'futbol'; break;
                                    case 'baloncesto': echo 'basketball-ball'; break;
                                    case 'tenis': echo 'table-tennis'; break;
                                    case 'natación': echo 'swimmer'; break;
                                    case 'gimnasio': echo 'dumbbell'; break;
                                    case 'ciclismo': echo 'bicycle'; break;
                                    default: echo 'tag';
                                }
                            ?>"></i>
                            <?php echo htmlspecialchars($producto['categoria']); ?>
                        </span>
                        <div class="product-rating">
                            <?php
                            $rating = $producto['valoracion'] ?? 0;
                            $full_stars = floor($rating);
                            $half_star = ($rating - $full_stars) >= 0.5 ? 1 : 0;
                            $empty_stars = 5 - $full_stars - $half_star;
                            
                            for ($i = 0; $i < $full_stars; $i++) {
                                echo '<i class="fas fa-star"></i>';
                            }
                            if ($half_star) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            }
                            for ($i = 0; $i < $empty_stars; $i++) {
                                echo '<i class="far fa-star"></i>';
                            }
                            ?>
                            <span>(<?php echo $rating; ?>)</span>
                        </div>
                        <div class="product-price">
                            <span class="current-price">$<?php echo number_format($producto['precio'], 2); ?></span>
                            <?php if (isset($producto['precio_anterior']) && $producto['precio_anterior'] > $producto['precio']): ?>
                                <span class="old-price">$<?php echo number_format($producto['precio_anterior'], 2); ?></span>
                                <span class="discount">-<?php echo number_format(($producto['precio_anterior'] - $producto['precio']) / $producto['precio_anterior'] * 100, 0); ?>%</span>
                            <?php endif; ?>
                        </div>
                        <form method="post" class="product-actions">
                            <input type="hidden" name="producto_id" value="<?php echo $producto['id']; ?>">
                            <input type="hidden" name="cantidad" value="1">
                            <button type="submit" name="agregar_carrito" class="add-to-cart">
                                <i class="fas fa-cart-plus"></i> Añadir
                            </button>
                            <button type="button" class="buy-now">
                                <i class="fas fa-bolt"></i> Comprar
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <script>
        // Menú Hamburguesa
        const menuToggle = document.getElementById('menu-toggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarClose = document.getElementById('sidebar-close');
        const overlay = document.getElementById('overlay');
        
        menuToggle.addEventListener('click', (e) => {
            e.preventDefault();
            sidebar.classList.add('active');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
        
        sidebarClose.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
        
        // Carrito
        const cartToggle = document.getElementById('cart-toggle');
        const cartSidebar = document.getElementById('cart-sidebar');
        const cartClose = document.getElementById('cart-close');
        const continueShopping = document.getElementById('continue-shopping');
        
        cartToggle.addEventListener('click', (e) => {
            e.preventDefault();
            cartSidebar.classList.add('active');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
        
        cartClose.addEventListener('click', () => {
            cartSidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
        
        if (continueShopping) {
            continueShopping.addEventListener('click', (e) => {
                e.preventDefault();
                cartSidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            });
        }
        
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            cartSidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
        
        // Actualizar cantidad en carrito
        document.querySelectorAll('.quantity-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const form = e.target.closest('.cart-item-form');
                const input = form.querySelector('.quantity-input');
                let value = parseInt(input.value);
                
                if (e.target.classList.contains('plus')) {
                    input.value = value + 1;
                } else if (e.target.classList.contains('minus') && value > 1) {
                    input.value = value - 1;
                }
                
                // Enviar el formulario automáticamente al cambiar la cantidad
                form.querySelector('.update-quantity-btn').click();
            });
        });
        
        // Actualizar cantidad al cambiar manualmente el input
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                if (this.value < 1) this.value = 1;
                this.closest('form').querySelector('.update-quantity-btn').click();
            });
        });
        
        // Confirmación para desactivar cuenta
        document.querySelector('.deactivate-btn')?.addEventListener('click', (e) => {
            if (!confirm('¿Estás seguro de que deseas desactivar tu cuenta? Esta acción no se puede deshacer.')) {
                e.preventDefault();
            }
        });
        
        // Efecto de aparición gradual para los productos
        document.querySelectorAll('.product-card').forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });
        
        // Animación de iconos al pasar el mouse
        document.querySelectorAll('.sidebar-menu a, .account-actions button').forEach(item => {
            item.addEventListener('mouseenter', function() {
                const icon = this.querySelector('i');
                if (icon) {
                    icon.style.transform = 'rotate(10deg) scale(1.1)';
                }
            });
            
            item.addEventListener('mouseleave', function() {
                const icon = this.querySelector('i');
                if (icon) {
                    icon.style.transform = '';
                }
            });
        });
    </script>
</body>
</html>