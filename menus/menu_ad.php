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

// Verificar si el usuario es admin
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Obtener información del usuario
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT nombre_completo, email, rol FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Verificar rol de administrador
if ($user['rol'] != 'admin' && $user['rol'] != 'jefe') {
    header("Location: index.php");
    exit();
}

// Obtener productos
$query = "SELECT * FROM productos LIMIT 8"; // Limitamos a 8 productos para el ejemplo
$result = $conn->query($query);
$productos = $result->fetch_all(MYSQLI_ASSOC);

// Si hay menos de 8 productos, creamos algunos de ejemplo
while (count($productos) < 8) {
    $productos[] = [
        'id' => count($productos) + 1,
        'nombre' => 'Producto Ejemplo ' . (count($productos) + 1),
        'descripcion' => 'Descripción del producto de ejemplo',
        'precio' => rand(50, 200),
        'stock' => rand(0, 30),
        'categoria' => ['Zapatillas', 'Ropa', 'Accesorios'][rand(0, 2)],
        'imagen' => 'https://source.unsplash.com/random/300x300?sig=' . rand(1, 1000),
        'valoracion' => rand(1, 50) / 10
    ];
}

// Cerrar sesión
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - InnovaSport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4895ef;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #4cc9f0;
            --warning-color: #f8961e;
            --error-color: #f72585;
            --text-color: #2b2d42;
            --text-light: #8d99ae;
            --bg-color: #f8f9fa;
            --card-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --gradient: linear-gradient(135deg, var(--primary-color), var(--accent-color));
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
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            height: 100vh;
            background: var(--dark-color);
            color: white;
            z-index: 1000;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            color: white;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .logo i {
            margin-right: 10px;
            color: var(--accent-color);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 1.2rem;
            font-weight: bold;
            margin-right: 1rem;
        }
        
        .user-info h3 {
            font-size: 1rem;
            margin-bottom: 0.3rem;
            color: white;
        }
        
        .user-info p {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .sidebar-menu {
            list-style: none;
            margin-bottom: 2rem;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 0.8rem 1rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar-menu i {
            margin-right: 1rem;
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }
        
        .logout-btn {
            display: flex;
            align-items: center;
            width: 100%;
            padding: 0.8rem 1rem;
            background: rgba(247, 37, 133, 0.1);
            color: var(--error-color);
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            cursor: pointer;
            transition: var(--transition);
            margin-top: auto;
        }
        
        .logout-btn i {
            margin-right: 1rem;
        }
        
        .logout-btn:hover {
            background: rgba(247, 37, 133, 0.2);
            transform: translateX(5px);
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 2.5rem;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
        }
        
        .header h1 {
            font-size: 2.2rem;
            color: var(--dark-color);
            font-weight: 700;
            position: relative;
            display: inline-block;
        }
        
        .header h1::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }
        
        .add-product-btn {
            padding: 0.8rem 1.8rem;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }
        
        .add-product-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4);
        }
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            display: flex;
            align-items: center;
            transition: var(--transition);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.2rem;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-icon.sales {
            background: linear-gradient(135deg, #7209b7, #b5179e);
        }
        
        .stat-icon.products {
            background: linear-gradient(135deg, #4361ee, #4cc9f0);
        }
        
        .stat-icon.users {
            background: linear-gradient(135deg, #f8961e, #f9c74f);
        }
        
        .stat-icon.revenue {
            background: linear-gradient(135deg, #43aa8b, #90be6d);
        }
        
        .stat-info h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stat-info p {
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        /* Product Cards */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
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
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }
        
        .product-image {
            height: 200px;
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
            top: 1rem;
            left: 1rem;
            background: var(--gradient);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 1;
        }
        
        .product-actions {
            position: absolute;
            top: 1rem;
            right: 1rem;
            display: flex;
            gap: 0.5rem;
            z-index: 1;
        }
        
        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: white;
            color: var(--text-color);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }
        
        .edit-btn {
            color: var(--warning-color);
        }
        
        .edit-btn:hover {
            background-color: #fef3c7;
            transform: scale(1.1);
        }
        
        .delete-btn {
            color: var(--error-color);
        }
        
        .delete-btn:hover {
            background-color: #fee2e2;
            transform: scale(1.1);
        }
        
        .product-info {
            padding: 1.5rem;
            position: relative;
        }
        
        .product-title {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }
        
        .product-category {
            font-size: 0.75rem;
            color: var(--text-light);
            margin-bottom: 0.8rem;
            display: inline-block;
            background-color: var(--light-color);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .product-price {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .product-stock {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 1rem;
        }
        
        .stock-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: var(--success-color);
        }
        
        .stock-low {
            background-color: var(--warning-color);
        }
        
        .stock-out {
            background-color: var(--error-color);
        }
        
        .product-rating {
            display: flex;
            align-items: center;
            margin-top: 1rem;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 250px;
            }
            
            .main-content {
                margin-left: 250px;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            }
            
            .main-content {
                margin-left: 0;
                padding: 1.5rem;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
        }
        
        @media (max-width: 576px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1.5rem;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-running"></i>
            <span>InnovaSport</span>
        </div>
        
        <div class="user-profile">
            <div class="user-avatar">
                <?php echo strtoupper(substr($user['nombre_completo'], 0, 1)); ?>
            </div>
            <div class="user-info">
                <h3><?php echo htmlspecialchars($user['nombre_completo']); ?></h3>
                <p><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="#" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="#"><i class="fas fa-box"></i> Productos</a></li>
            <li><a href="#"><i class="fas fa-users"></i> Usuarios</a></li>
            <li><a href="#"><i class="fas fa-shopping-cart"></i> Pedidos</a></li>
            <li><a href="#"><i class="fas fa-chart-line"></i> Reportes</a></li>
            <li><a href="#"><i class="fas fa-cog"></i> Configuración</a></li>
        </ul>
        
        <form method="get" action="">
            <button type="submit" name="logout" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
            </button>
        </form>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Panel de Administración</h1>
            <a href="prod.php?action=create" class="add-product-btn">
                <i class="fas fa-plus"></i> Nuevo Producto
            </a>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon sales">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <h3>$12,458</h3>
                    <p>Ventas Hoy</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon products">
                    <i class="fas fa-box-open"></i>
                </div>
                <div class="stat-info">
                    <h3>143</h3>
                    <p>Productos</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon users">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3>2,156</h3>
                    <p>Usuarios</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-info">
                    <h3>$48,752</h3>
                    <p>Ingresos Mensuales</p>
                </div>
            </div>
        </div>
        
        <h2 style="margin-bottom: 1.5rem; font-size: 1.5rem; color: var(--dark-color);">Productos Destacados</h2>
        
        <div class="products-grid">
            <?php foreach ($productos as $producto): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($producto['imagen']); ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
                        <span class="product-badge"><?php echo htmlspecialchars($producto['categoria']); ?></span>
                        
                        <div class="product-actions">
                            <a href="prod.php?action=edit&id=<?php echo $producto['id']; ?>" class="action-btn edit-btn" title="Editar">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="prod.php?action=delete&id=<?php echo $producto['id']; ?>" class="action-btn delete-btn" title="Eliminar" onclick="return confirm('¿Estás seguro de eliminar este producto?');">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title"><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                        <div class="product-price">$<?php echo number_format($producto['precio'], 2); ?></div>
                        
                        <div class="product-stock">
                            <span class="stock-indicator <?php 
                                echo ($producto['stock'] > 10) ? '' : 
                                    (($producto['stock'] > 0) ? 'stock-low' : 'stock-out'); 
                            ?>"></span>
                            <span>
                                <?php 
                                echo ($producto['stock'] > 10) ? 'En stock' : 
                                    (($producto['stock'] > 0) ? 'Stock bajo' : 'Agotado'); 
                                ?> (<?php echo $producto['stock']; ?>)
                            </span>
                        </div>
                        
                        <div class="product-rating">
                            <?php
                            $rating = $producto['valoracion'] ?? 0;
                            $full_stars = floor($rating);
                            $half_star = ($rating - $full_stars) >= 0.5 ? 1 : 0;
                            $empty_stars = 5 - $full_stars - $half_star;
                            
                            for ($i = 0; $i < $full_stars; $i++) {
                                echo '<i class="fas fa-star" style="color: #f9c74f;"></i>';
                            }
                            if ($half_star) {
                                echo '<i class="fas fa-star-half-alt" style="color: #f9c74f;"></i>';
                            }
                            for ($i = 0; $i < $empty_stars; $i++) {
                                echo '<i class="far fa-star" style="color: #f9c74f;"></i>';
                            }
                            ?>
                            <span style="color: var(--text-light); margin-left: 5px;">(<?php echo $rating; ?>)</span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>