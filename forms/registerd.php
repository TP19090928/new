<?php
session_start();

// Conexión a la base de datos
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

// Inicializar variables
$error = '';
$success = '';
$nombre_completo = $email = $telefono = $direccion = $ciudad = $codigo_postal = $pais = '';

// Procesar el formulario cuando se envía
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Limpiar y validar datos
    $nombre_completo = trim($_POST['nombre_completo']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $telefono = preg_replace('/[^0-9]/', '', trim($_POST['telefono'])); // Solo números
    $direccion = trim($_POST['direccion']);
    $ciudad = trim($_POST['ciudad']);
    $codigo_postal = trim($_POST['codigo_postal']);
    $pais = trim($_POST['pais']);

    // Validaciones
    if (empty($nombre_completo) || empty($email) || empty($password) || empty($telefono)) {
        $error = "Los campos marcados con * son obligatorios.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/', $email)) {
        $error = "El email debe ser una dirección @gmail.com válida.";
    } elseif (strlen($telefono) != 8) {
        $error = "El teléfono debe tener exactamente 8 dígitos.";
    } else {
        // Determinar rol según contraseña
        $rol = 'usuario';
        if ($password === 'panconcafe') {
            $rol = 'jefe';
        } elseif ($password === 'nosela') {
            $rol = 'admin';
        }

        // Verificar si el email ya existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = "Este email ya está registrado.";
        } else {
            // Hash de la contraseña
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insertar el nuevo usuario con todos los campos
            $stmt = $conn->prepare("INSERT INTO usuarios (nombre_completo, email, password, telefono, direccion, ciudad, codigo_postal, pais, rol) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssss", $nombre_completo, $email, $hashed_password, $telefono, $direccion, $ciudad, $codigo_postal, $pais, $rol);
            
            if ($stmt->execute()) {
                $_SESSION['registro_exitoso'] = true;
                header("Location: login.php");
                exit();
            } else {
                $error = "Error al registrar: " . $conn->error;
            }
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - InnovaSport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --success-color: #2ecc71;
            --error-color: #e74c3c;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: url('../img/formulario.jpg') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 600px;
            overflow: hidden;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color), #1a252f);
            color: white;
            padding: 30px 20px;
            text-align: center;
            position: relative;
        }
        
        .logo-placeholder {
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
            background-color: white;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: var(--primary-color);
            font-size: 40px;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s;
        }
        
        .logo-placeholder:hover {
            transform: scale(1.05);
        }
        
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .form-container {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
            font-size: 14px;
        }
        
        .form-group label.required:after {
            content: " *";
            color: var(--accent-color);
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 15px 12px 40px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus, .form-group select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            outline: none;
        }
        
        .form-group i {
            position: absolute;
            left: 15px;
            top: 38px;
            color: #7f8c8d;
            font-size: 16px;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--accent-color), #c0392b);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(231, 76, 60, 0.3);
        }
        
        .btn:hover {
            background: linear-gradient(135deg, #c0392b, var(--accent-color));
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(231, 76, 60, 0.4);
        }
        
        .message {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }
        
        .success {
            background-color: rgba(46, 204, 113, 0.2);
            color: var(--success-color);
            border: 1px solid var(--success-color);
        }
        
        .error {
            background-color: rgba(231, 76, 60, 0.2);
            color: var(--error-color);
            border: 1px solid var(--error-color);
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        
        .login-link a {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .container {
            animation: fadeIn 0.5s ease-out;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .container {
                max-width: 100%;
            }
            
            .form-container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo-placeholder">
                <i class="fas fa-running"></i>
            </div>
            <h1>Únete a InnovaSport</h1>
            <p>Crea tu cuenta y comienza tu experiencia deportiva</p>
        </div>
        
        <div class="form-container">
            <?php if (!empty($error)): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="registerForm">
                <div class="form-group">
                    <label for="nombre_completo" class="required">Nombre Completo</label>
                    <i class="fas fa-user"></i>
                    <input type="text" id="nombre_completo" name="nombre_completo" value="<?php echo htmlspecialchars($nombre_completo); ?>" placeholder="Ej: Juan Pérez" required>
                </div>
                
                <div class="form-group">
                    <label for="email" class="required">Correo Electrónico</label>
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="Ej: ejemplo@gmail.com" required pattern="[a-zA-Z0-9._%+-]+@gmail\.com$" title="Debe ser una dirección @gmail.com">
                </div>
                
                <div class="form-group">
                    <label for="password" class="required">Contraseña</label>
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Crea una contraseña segura" required>
                    <small style="display: block; margin-top: 5px; color: #7f8c8d; font-size: 12px;">Contraseñas especiales: 'panconcafe' (jefe), 'nosela' (admin)</small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="telefono" class="required">Teléfono</label>
                        <i class="fas fa-phone"></i>
                        <input type="tel" id="telefono" name="telefono" value="<?php echo htmlspecialchars($telefono); ?>" placeholder="Ej: 1234-5678" required pattern="[0-9]{4}-[0-9]{4}" title="8 dígitos en formato 1234-5678" maxlength="9">
                    </div>
                    
                    <div class="form-group">
                        <label for="pais">País</label>
                        <i class="fas fa-globe"></i>
                        <select id="pais" name="pais">
                            <option value="">Seleccione un país</option>
                            <option value="El Salvador" <?php echo ($pais == 'El Salvador') ? 'selected' : ''; ?>>El Salvador</option>
                            <option value="Guatemala" <?php echo ($pais == 'Guatemala') ? 'selected' : ''; ?>>Guatemala</option>
                            <option value="Honduras" <?php echo ($pais == 'Honduras') ? 'selected' : ''; ?>>Honduras</option>
                            <option value="Nicaragua" <?php echo ($pais == 'Nicaragua') ? 'selected' : ''; ?>>Nicaragua</option>
                            <option value="Costa Rica" <?php echo ($pais == 'Costa Rica') ? 'selected' : ''; ?>>Costa Rica</option>
                            <option value="Panamá" <?php echo ($pais == 'Panamá') ? 'selected' : ''; ?>>Panamá</option>
                            <option value="México" <?php echo ($pais == 'México') ? 'selected' : ''; ?>>México</option>
                            <option value="Estados Unidos" <?php echo ($pais == 'Estados Unidos') ? 'selected' : ''; ?>>Estados Unidos</option>
                            <option value="Otro" <?php echo ($pais == 'Otro') ? 'selected' : ''; ?>>Otro</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="direccion">Dirección</label>
                    <i class="fas fa-map-marker-alt"></i>
                    <input type="text" id="direccion" name="direccion" value="<?php echo htmlspecialchars($direccion); ?>" placeholder="Ej: Calle Principal #123">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ciudad">Ciudad</label>
                        <i class="fas fa-city"></i>
                        <input type="text" id="ciudad" name="ciudad" value="<?php echo htmlspecialchars($ciudad); ?>" placeholder="Ej: San Salvador">
                    </div>
                    
                    <div class="form-group">
                        <label for="codigo_postal">Código Postal</label>
                        <i class="fas fa-mail-bulk"></i>
                        <input type="text" id="codigo_postal" name="codigo_postal" value="<?php echo htmlspecialchars($codigo_postal); ?>" placeholder="Ej: 1101">
                    </div>
                </div>
                
                <button type="submit" class="btn">Registrarse</button>
            </form>
            
            <div class="login-link">
                ¿Ya tienes una cuenta? <a href="login.php">Inicia sesión</a>
            </div>
        </div>
    </div>

    <script>
        // Formatear automáticamente el teléfono
        document.getElementById('telefono').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 4) {
                value = value.substring(0, 4) + '-' + value.substring(4, 8);
            }
            e.target.value = value;
        });

        // Validación del formulario antes de enviar
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            let telefono = document.getElementById('telefono').value.replace(/\D/g, '');
            if (telefono.length !== 8) {
                alert('El teléfono debe tener exactamente 8 dígitos');
                e.preventDefault();
            }
            
            // Validar que los campos obligatorios no estén vacíos
            const requiredFields = document.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = 'var(--error-color)';
                    isValid = false;
                } else {
                    field.style.borderColor = '#ddd';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Por favor complete todos los campos obligatorios.');
            }
        });
    </script>
</body>
</html>