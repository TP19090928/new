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
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'jefe')) {
    header("Location: login.php");
    exit();
}

// Obtener categorías de la base de datos
$categorias = [];
$cat_query = $conn->query("SELECT id, nombre FROM categorias");
if ($cat_query && $cat_query->num_rows > 0) {
    while ($row = $cat_query->fetch_assoc()) {
        $categorias[$row['id']] = $row['nombre'];
    }
}

// Variables para el formulario
$action = $_GET['action'] ?? 'create';
$producto = [
    'id' => '', 
    'nombre' => '', 
    'descripcion' => '', 
    'precio' => '', 
    'precio_anterior' => '', 
    'imagen' => '', 
    'categoria' => key($categorias), // Primera categoría por defecto
    'stock' => 0, 
    'valoracion' => 0.00,
    'destacado' => 0
];
$errors = [];

// Cargar datos del producto si es edición
if (($action == 'edit' || $action == 'delete') && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $producto = $result->fetch_assoc();
    } else {
        header("Location: admin.php");
        exit();
    }
    $stmt->close();
}

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $producto['nombre'] = trim($_POST['nombre']);
    $producto['descripcion'] = trim($_POST['descripcion']);
    $producto['precio'] = floatval($_POST['precio']);
    $producto['precio_anterior'] = floatval($_POST['precio_anterior']);
    $producto['categoria'] = intval($_POST['categoria']);
    $producto['stock'] = intval($_POST['stock']);
    $producto['valoracion'] = floatval($_POST['valoracion']);
    $producto['destacado'] = isset($_POST['destacado']) ? 1 : 0;
    
    // Validaciones
    if (empty($producto['nombre'])) {
        $errors['nombre'] = "El nombre es obligatorio";
    }
    
    if ($producto['precio'] <= 0) {
        $errors['precio'] = "El precio debe ser mayor a 0";
    }
    
    if ($producto['precio_anterior'] < 0) {
        $errors['precio_anterior'] = "El precio anterior no puede ser negativo";
    }
    
    // Procesar imagen
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        $file_type = $_FILES['imagen']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $upload_dir = 'uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $file_name = 'product_' . uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $file_path)) {
                // Eliminar imagen anterior si existe
                if (!empty($producto['imagen']) && file_exists($producto['imagen'])) {
                    unlink($producto['imagen']);
                }
                $producto['imagen'] = $file_path;
            } else {
                $errors['imagen'] = "Error al subir la imagen";
            }
        } else {
            $errors['imagen'] = "Solo se permiten imágenes JPEG, PNG o WEBP";
        }
    } elseif ($action == 'create' && empty($producto['imagen'])) {
        $errors['imagen'] = "La imagen es obligatoria";
    }
    
    // Si no hay errores, guardar en la base de datos
    if (empty($errors)) {
        if ($action == 'create') {
            $stmt = $conn->prepare("INSERT INTO productos 
                                  (nombre, descripcion, precio, precio_anterior, imagen, categoria, stock, valoracion, destacado) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssddssidi", 
                $producto['nombre'],
                $producto['descripcion'],
                $producto['precio'],
                $producto['precio_anterior'],
                $producto['imagen'],
                $producto['categoria'],
                $producto['stock'],
                $producto['valoracion'],
                $producto['destacado']
            );
        } elseif ($action == 'edit') {
            $producto['id'] = intval($_POST['id']);
            
            // Si no se subió nueva imagen, mantener la existente
            $update_image = !empty($producto['imagen']) ? ", imagen = ?" : "";
            $params = [
                $producto['nombre'],
                $producto['descripcion'],
                $producto['precio'],
                $producto['precio_anterior'],
                $producto['categoria'],
                $producto['stock'],
                $producto['valoracion'],
                $producto['destacado'],
                $producto['id']
            ];
            
            if (!empty($producto['imagen'])) {
                array_splice($params, 4, 0, [$producto['imagen']]);
            }
            
            $stmt = $conn->prepare("UPDATE productos SET 
                                  nombre = ?, 
                                  descripcion = ?, 
                                  precio = ?, 
                                  precio_anterior = ? 
                                  $update_image,
                                  categoria = ?, 
                                  stock = ?, 
                                  valoracion = ?,
                                  destacado = ?
                                  WHERE id = ?");
            
            $types = "ssdd".(!empty($producto['imagen']) ? "s" : "")."sidi";
            $stmt->bind_param($types, ...$params);
        }
        
        if ($stmt->execute()) {
            header("Location: admin.php");
            exit();
        } else {
            $errors['general'] = "Error al guardar el producto: " . $conn->error;
        }
        $stmt->close();
    }
} elseif ($action == 'delete' && isset($_GET['id'])) {
    // Eliminar producto
    $id = intval($_GET['id']);
    
    // Obtener imagen para eliminarla
    $stmt = $conn->prepare("SELECT imagen FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product_data = $result->fetch_assoc();
    $stmt->close();
    
    // Eliminar imagen si existe
    if (!empty($product_data['imagen']) && file_exists($product_data['imagen'])) {
        unlink($product_data['imagen']);
    }
    
    // Eliminar de la base de datos
    $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: admin.php");
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($action); ?> Producto - InnovaSport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1e88e5;  /* Azul principal */
            --primary-dark: #1565c0;  /* Azul oscuro */
            --primary-light: #42a5f5;  /* Azul claro */
            --secondary: #ffc107;  /* Amarillo principal */
            --secondary-dark: #ffa000;  /* Amarillo oscuro */
            --accent: #ff5722;  /* Naranja para acentos */
            --light: #f5f5f5;
            --light-gray: #e0e0e0;
            --dark: #212121;
            --text: #424242;
            --text-light: #757575;
            --success: #4caf50;
            --warning: #ff9800;
            --danger: #f44336;
            --bg: #fafafa;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 8px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }
        
        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            color: white;
            text-decoration: none;
            gap: 0.75rem;
        }
        
        .logo-icon {
            font-size: 1.8rem;
            color: var(--secondary);
        }
        
        .nav-link {
            color: var(--dark);
            background-color: var(--secondary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            transition: var(--transition);
            font-weight: 500;
        }
        
        .nav-link:hover {
            background-color: var(--secondary-dark);
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        /* Form Container */
        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .form-card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid var(--light-gray);
        }
        
        .form-card:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }
        
        .form-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 1.5rem 2rem;
            position: relative;
        }
        
        .form-title {
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .form-icon {
            font-size: 1.8rem;
            color: var(--secondary);
        }
        
        .form-body {
            padding: 2rem;
        }
        
        /* Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group.full-width {
            grid-column: span 2;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--light-gray);
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
            background-color: var(--light);
        }
        
        .form-control:focus {
            border-color: var(--primary-light);
            outline: none;
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.2);
            background-color: white;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .form-image-preview {
            max-width: 100%;
            max-height: 200px;
            margin-top: 1rem;
            display: block;
            border-radius: var(--border-radius);
            border: 1px solid var(--light-gray);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-top: 1rem;
        }
        
        .checkbox-label {
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        /* Buttons */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            box-shadow: 0 4px 15px rgba(30, 136, 229, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(30, 136, 229, 0.4);
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        
        .btn-outline:hover {
            background-color: rgba(30, 136, 229, 0.05);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--secondary), var(--secondary-dark));
            color: var(--dark);
            box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
        }
        
        .btn-warning:hover {
            background: linear-gradient(135deg, var(--secondary-dark), var(--secondary));
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(255, 193, 7, 0.4);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #d32f2f);
            color: white;
            box-shadow: 0 4px 15px rgba(244, 67, 54, 0.3);
        }
        
        .btn-danger:hover {
            background: linear-gradient(135deg, #d32f2f, var(--danger));
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(244, 67, 54, 0.4);
        }
        
        /* Error Messages */
        .error-message {
            color: var(--danger);
            font-size: 0.875rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-danger {
            background-color: rgba(244, 67, 54, 0.1);
            color: var(--danger);
            border: 1px solid rgba(244, 67, 54, 0.2);
        }
        
        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--light-gray);
        }
        
        /* Price Comparison */
        .price-comparison {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        
        .current-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .old-price {
            font-size: 1rem;
            color: var(--text-light);
            text-decoration: line-through;
        }
        
        .discount-badge {
            background-color: var(--danger);
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .container {
                margin: 1rem auto;
                padding: 0 1rem;
            }
            
            .form-body {
                padding: 1.5rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .navbar {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="admin.php" class="logo">
            <i class="fas fa-running logo-icon"></i>
            <span>InnovaSport Admin</span>
        </a>
        
        <div>
            <a href="../menus/menu_ad.php" class="nav-link">
                <i class="fas fa-arrow-left"></i> Volver al Panel
            </a>
        </div>
    </nav>
    
    <!-- Form Container -->
    <div class="container">
        <div class="form-card">
            <div class="form-header">
                <h1 class="form-title">
                    <i class="fas fa-<?php echo $action == 'create' ? 'plus-circle' : 'edit'; ?> form-icon"></i>
                    <?php 
                    echo ucfirst($action) . ' Producto';
                    if ($action == 'edit') echo ': ' . htmlspecialchars($producto['nombre']);
                    ?>
                </h1>
            </div>
            
            <div class="form-body">
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?php echo $action; ?>">
                    <input type="hidden" name="id" value="<?php echo $producto['id']; ?>">
                    
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="nombre" class="form-label">Nombre del Producto *</label>
                            <input type="text" id="nombre" name="nombre" class="form-control" 
                                   value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>
                            <?php if (!empty($errors['nombre'])): ?>
                                <span class="error-message"><i class="fas fa-exclamation-circle"></i> <?php echo $errors['nombre']; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea id="descripcion" name="descripcion" class="form-control"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="precio" class="form-label">Precio Actual *</label>
                            <input type="number" id="precio" name="precio" class="form-control" 
                                   value="<?php echo htmlspecialchars($producto['precio']); ?>" step="0.01" min="0" required>
                            <?php if (!empty($errors['precio'])): ?>
                                <span class="error-message"><i class="fas fa-exclamation-circle"></i> <?php echo $errors['precio']; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="precio_anterior" class="form-label">Precio Anterior</label>
                            <input type="number" id="precio_anterior" name="precio_anterior" class="form-control" 
                                   value="<?php echo htmlspecialchars($producto['precio_anterior']); ?>" step="0.01" min="0">
                            <?php if (!empty($errors['precio_anterior'])): ?>
                                <span class="error-message"><i class="fas fa-exclamation-circle"></i> <?php echo $errors['precio_anterior']; ?></span>
                            <?php endif; ?>
                            
                            <?php if ($producto['precio_anterior'] > 0 && $producto['precio'] > 0): ?>
                                <div class="price-comparison">
                                    <span class="current-price">$<?php echo number_format($producto['precio'], 2); ?></span>
                                    <span class="old-price">$<?php echo number_format($producto['precio_anterior'], 2); ?></span>
                                    <?php 
                                    $discount = 100 - ($producto['precio'] / $producto['precio_anterior'] * 100);
                                    if ($discount > 0) {
                                        echo '<span class="discount-badge">-' . number_format($discount, 0) . '%</span>';
                                    }
                                    ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria" class="form-label">Categoría *</label>
                            <select id="categoria" name="categoria" class="form-control" required>
                                <?php foreach ($categorias as $id => $nombre): ?>
                                    <option value="<?php echo $id; ?>" <?php echo $producto['categoria'] == $id ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($nombre); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="stock" class="form-label">Stock</label>
                            <input type="number" id="stock" name="stock" class="form-control" 
                                   value="<?php echo htmlspecialchars($producto['stock']); ?>" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="valoracion" class="form-label">Valoración (0-5)</label>
                            <input type="number" id="valoracion" name="valoracion" class="form-control" 
                                   value="<?php echo htmlspecialchars($producto['valoracion']); ?>" step="0.1" min="0" max="5">
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="destacado" name="destacado" 
                                       <?php echo $producto['destacado'] ? 'checked' : ''; ?>>
                                <label for="destacado" class="checkbox-label">Producto Destacado</label>
                            </div>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="imagen" class="form-label">Imagen del Producto <?php echo $action == 'create' ? '*' : ''; ?></label>
                            <input type="file" id="imagen" name="imagen" class="form-control" accept="image/*" <?php echo $action == 'create' ? 'required' : ''; ?>>
                            <?php if (!empty($errors['imagen'])): ?>
                                <span class="error-message"><i class="fas fa-exclamation-circle"></i> <?php echo $errors['imagen']; ?></span>
                            <?php endif; ?>
                            
                            <?php if (!empty($producto['imagen'])): ?>
                                <img src="<?php echo htmlspecialchars($producto['imagen']); ?>" class="form-image-preview">
                                <small class="text-muted">Imagen actual. Subir nueva imagen para reemplazar.</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Producto
                        </button>
                        
                        <a href="admin.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        
                        <?php if ($action == 'edit'): ?>
                            <a href="prod.php?action=delete&id=<?php echo $producto['id']; ?>" class="btn btn-danger" onclick="return confirm('¿Estás seguro de eliminar este producto?');">
                                <i class="fas fa-trash"></i> Eliminar Producto
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>