<?php
// Archivo: welcome.php
$page_title = "Bienvenido a InnovaSport";
$company_name = "InnovaSport";
$slogan = "Innovación y Pasión en Cada Deporte";
$welcome_message = "Gracias por visitarnos. Somos líderes en equipamiento deportivo de alta calidad.";
$logo_path = "./img/inno.jpg"; // Ruta a tu imagen de logo
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Estilos CSS ultra modernos para InnovaSport */
        :root {
            --primary-color: #0a1a4a;
            --secondary-color: #ff2d55;
            --accent-color: #ffd700;
            --light-color: #f8f9fa;
            --dark-color: #121212;
            --gradient: linear-gradient(145deg, #0a1a4a 0%, #1e3a8a 50%, #ff2d55 100%);
            --neon-effect: 0 0 10px rgba(255, 215, 0, 0.7);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: var(--dark-color);
            color: var(--light-color);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        .hero {
            background: var(--gradient);
            color: white;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 2rem;
            position: relative;
            overflow: hidden;
            clip-path: polygon(0 0, 100% 0, 100% 90%, 0 100%);
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=1350&q=80') no-repeat center center/cover;
            opacity: 0.08;
            z-index: 0;
        }
        
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><circle cx="20" cy="20" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="20" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="50" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="10" cy="80" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="90" cy="80" r="1" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: 100px 100px;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 1200px;
            padding: 0 2rem;
            margin-bottom: 3rem;
            animation: fadeIn 1.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .logo-container {
            margin-bottom: 2rem;
            display: flex;
            justify-content: center;
            animation: pulse 2s infinite alternate;
        }
        
        .logo-img {
            height: 120px;
            width: auto;
            filter: drop-shadow(0 0 15px rgba(255, 215, 0, 0.5));
            transition: all 0.5s ease;
        }
        
        .logo-img:hover {
            transform: scale(1.05) rotate(-5deg);
            filter: drop-shadow(0 0 20px rgba(255, 215, 0, 0.8));
        }
        
        .slogan {
            font-size: 2.2rem;
            margin-bottom: 2rem;
            font-weight: 600;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
            position: relative;
            display: inline-block;
            background: linear-gradient(to right, #fff, #f1f1f1);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .slogan::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 150px;
            height: 3px;
            background: var(--accent-color);
            border-radius: 3px;
            box-shadow: var(--neon-effect);
        }
        
        .welcome-message {
            font-size: 1.3rem;
            margin: 0 auto 3rem;
            max-width: 700px;
            line-height: 1.8;
            font-weight: 300;
            opacity: 0.9;
        }
        
        .cta-container {
            width: 100%;
            display: flex;
            justify-content: center;
            margin-bottom: 5rem;
            position: relative;
        }
        
        .cta-button {
            display: inline-block;
            background: linear-gradient(45deg, var(--accent-color), #ffcc00);
            color: var(--primary-color);
            padding: 1.3rem 3.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.4s ease;
            border: none;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-size: 1.1rem;
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.4);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        
        .cta-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
            z-index: -1;
        }
        
        .cta-button:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(255, 215, 0, 0.6);
        }
        
        .cta-button:hover::before {
            left: 100%;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2.5rem;
            margin: 0 auto 6rem;
            max-width: 1200px;
            padding: 0 2rem;
        }
        
        .feature-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 2.5rem 2rem;
            border-radius: 20px;
            backdrop-filter: blur(12px);
            transition: all 0.5s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .feature-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--accent-color);
            box-shadow: var(--neon-effect);
        }
        
        .feature-item:hover {
            transform: translateY(-10px) scale(1.03);
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }
        
        .feature-icon {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            color: var(--accent-color);
            background: rgba(0, 0, 0, 0.3);
            width: 90px;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin-left: auto;
            margin-right: auto;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .feature-item h3 {
            font-size: 1.5rem;
            margin-bottom: 1.2rem;
            color: white;
            font-weight: 600;
        }
        
        .feature-item p {
            font-size: 1.05rem;
            opacity: 0.9;
            font-weight: 300;
        }
        
        .footer {
            width: 100%;
            padding: 3rem 2rem 2rem;
            text-align: center;
            /* background: rgba(197, 197, 197, 0.3); */
            backdrop-filter: blur(10px);
            position: relative;
            z-index: 2;
        }
        
        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color), var(--secondary-color));
        }
        
        .copyright {
            color: white;
            font-size: 0.9rem;
            opacity: 0.7;
            margin-bottom: 1.5rem;
            letter-spacing: 0.5px;
        }
        
        .social-links {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .social-links a {
            color: white;
            font-size: 1.5rem;
            transition: all 0.3s ease;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
        }
        
        .social-links a:hover {
            color: var(--accent-color);
            transform: translateY(-5px) scale(1.1);
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.3);
        }
        
        @media (max-width: 768px) {
            .hero {
                clip-path: polygon(0 0, 100% 0, 100% 95%, 0 100%);
                padding: 1.5rem;
            }
            
            .logo-img {
                height: 100px;
            }
            
            .slogan {
                font-size: 1.8rem;
            }
            
            .welcome-message {
                font-size: 1.1rem;
            }
            
            .features {
                grid-template-columns: 1fr;
                margin-bottom: 4rem;
            }
            
            .cta-button {
                padding: 1.1rem 2.5rem;
            }
            
            .footer {
                padding: 2rem 1.5rem;
            }
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <section class="hero">
        <div class="particles"></div>
        <div class="hero-content">
            <div class="logo-container">
                <img src="<?php echo $logo_path; ?>" alt="InnovaSport Logo" class="logo-img">
            </div>
            <p class="slogan"><?php echo $slogan; ?></p>
            <p class="welcome-message"><?php echo $welcome_message; ?></p>
            
            <div class="cta-container">
                <a href="./forms/registerd.php" class="cta-button">EMPEZAR <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <div class="features">
                <div class="feature-item">
                    <div class="feature-icon"><i class="fas fa-trophy"></i></div>
                    <h3>Calidad Premium</h3>
                    <p>Productos diseñados para máximo rendimiento y durabilidad</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fas fa-rocket"></i></div>
                    <h3>Innovación</h3>
                    <p>Tecnología deportiva de vanguardia para mejorar tu juego</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fas fa-heartbeat"></i></div>
                    <h3>Pasión</h3>
                    <p>Hecho por deportistas para deportistas que buscan superarse</p>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
            <p class="copyright">© <?php echo date('Y'); ?> InnovaSport. Todos los derechos reservados.</p>
        </div>
    </section>
</body>
</html>