<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Yanet Hospital Specialists</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Noto+Sans+Ethiopic:wght@300;400;600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: all 0.3s ease-in-out;
        }

        body {
            font-family: 'Poppins', 'Noto Sans Ethiopic', sans-serif;
            background: url('images/yanet17.jpg') no-repeat center center fixed;
            background-size: cover;
            color: white;
            line-height: 1.8;
            scroll-behavior: smooth;
        }

        /* Non-Interactive Elements */
        h1,
        h2,
        h3,
        h4,
        h5,
        p,
        img {
            pointer-events: none;
            user-select: none;
        }

        /* Overlay */
        .overlay {
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.7) 0%, rgba(30, 64, 175, 0.7) 100%);
            min-height: 100vh;
            padding: 3rem 0;
        }

        /* Header */
        header {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            animation: headerSlideDown 0.8s ease-out;
        }

        @keyframes headerSlideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }

        .logo img {
            border-radius: 50%;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .logo:hover img {
            transform: rotate(360deg);
        }

        .logo h1 {
            font-size: 2rem;
            font-weight: 600;
            background: linear-gradient(to right, #fff, #e0e7ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .logo h2 {
            font-size: 1.5rem;
            font-weight: 500;
        }

        nav ul {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            padding: 1rem 0;
            list-style: none;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            position: relative;
            overflow: hidden;
        }

        nav ul li a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background-color: white;
        }

        nav ul li a:hover::before {
            width: 100%;
        }

        nav ul li a:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        nav ul li a:focus {
            outline: 2px solid #fff;
            outline-offset: 2px;
        }

        /* Main Content */
        .container {
            padding: 2rem 0;
        }

        .main-title {
            font-size: 2.5rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 2rem;
            background: linear-gradient(to right, #fff, #e0e7ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: fadeInUp 0.8s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Specialty Title */
        .specialty-title {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0.3) 100%);
            backdrop-filter: blur(10px);
            padding: 1rem;
            border-radius: 1rem;
            text-align: center;
            margin-bottom: 2rem;
            cursor: pointer;
            transform-style: preserve-3d;
        }

        .specialty-title:hover {
            transform: translateY(-5px) rotateX(5deg);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .specialty-title h2 {
            font-size: 1.8rem;
            font-weight: 600;
            color: white;
            margin: 0;
        }

        /* Cards */
        .card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(240, 249, 255, 0.95) 100%);
            border-radius: 1rem;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            position: relative;
            transform-style: preserve-3d;
            perspective: 1000px;
            cursor: pointer;
            animation: fadeInUp 0.8s ease forwards;
        }

        .card:nth-child(1) {
            animation-delay: 0.2s;
        }

        .card:nth-child(2) {
            animation-delay: 0.4s;
        }

        .card:nth-child(3) {
            animation-delay: 0.6s;
        }

        .card:hover {
            transform: translateY(-10px) rotateX(10deg) scale(1.03);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .card:focus {
            outline: 2px solid #3b82f6;
            outline-offset: 2px;
        }

        .card img {
            border-top-left-radius: 1rem;
            border-top-right-radius: 1rem;
            height: 200px;
            object-fit: cover;
            width: 100%;
        }

        .card:hover img {
            transform: scale(1.05);
        }

        .card-body {
            padding: 1.5rem;
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1e3a8a;
            margin-bottom: 0.5rem;
        }

        .card-text {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
        }

        .card-text strong {
            color: #1e3a8a;
        }

        /* Footer */
        footer {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: white;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 -4px 6px rgba(0, 0, 0, 0.1);
        }

        footer p {
            font-size: 0.9rem;
            margin: 0.5rem 0;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            header {
                padding: 1rem;
            }

            .logo h1 {
                font-size: 1.5rem;
            }

            .logo h2 {
                font-size: 1.2rem;
            }

            nav ul {
                flex-direction: column;
                gap: 0.5rem;
            }

            .main-title {
                font-size: 2rem;
            }

            .specialty-title h2 {
                font-size: 1.5rem;
            }

            .card {
                margin-bottom: 1.5rem;
            }
        }

        /* Accessibility */
        a:focus,
        .card:focus {
            outline: 2px solid #3b82f6;
            outline-offset: 2px;
        }
    </style>
</head>

<body>
    <header>
        <div class="container">
            <div class="logo">
                <img src="images/logo.jpg" alt="Yanet Hospital Logo" height="120px" width="120px">
                <h1>YANET ሆስፒታል</h1>
                <h2>Yanet Hospital</h2>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="appointments.php">Appointments</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="Registration.php">Registration</a></li>
                    <li><a href="login.php">Login</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="overlay">
        <div class="container">
            <h1 class="main-title">Our Specialists at Yanet Hospital | በያኔት ሆስፒታል ያሉ ስፔሻሊስቶች</h1>

            <!-- Dentists Section -->
            <div class="specialty-title" tabindex="0">
                <h2>Dentists | የጥርስ ሐኪሞች</h2>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card text-dark" tabindex="0">
                        <img src="images/dentist1.jpg" class="card-img-top" alt="Dr. Desalew Aleganh">
                        <div class="card-body">
                            <h5 class="card-title">Dr. Desalew Aleganh</h5>
                            <p class="card-text"><strong>Senior Dentist</strong></p>
                            <p>Expert in cosmetic and general dentistry.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card text-dark" tabindex="0">
                        <img src="images/dentist2.jpg" class="card-img-top" alt="Dr. Lema Teshager">
                        <div class="card-body">
                            <h5 class="card-title">Dr. Lema Teshager</h5>
                            <p class="card-text"><strong>Pediatric Dentist</strong></p>
                            <p>Specialist in children's dental care.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card text-dark" tabindex="0">
                        <img src="images/yanet7.jpg" class="card-img-top" alt="Dr. Emabet Adisu">
                        <div class="card-body">
                            <h5 class="card-title">Dr. Emabet Adisu</h5>
                            <p class="card-text"><strong>Orthodontist</strong></p>
                            <p>Expert in braces and dental alignment.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cardiologists Section -->
            <div class="specialty-title" tabindex="0">
                <h2>Cardiologists | የልብ ሐኪሞች</h2>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card text-dark" tabindex="0">
                        <img src="images/cardiologist1.jpg" class="card-img-top" alt="Dr. John D">
                        <div class="card-body">
                            <h5 class="card-title">Dr. John D</h5>
                            <p class="card-text"><strong>Heart Specialist</strong></p>
                            <p>Expert in heart disease and treatments.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card text-dark" tabindex="0">
                        <img src="images/cardiologist2.jpg" class="card-img-top" alt="Dr. Dwit Gadisa">
                        <div class="card-body">
                            <h5 class="card-title">Dr. Dwit Gadisa</h5>
                            <p class="card-text"><strong>Cardiovascular Surgeon</strong></p>
                            <p>Specialist in heart surgery and transplants.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Neurologists Section -->
            <div class="specialty-title" tabindex="0">
                <h2>Neurologists | የነርቭ ሐኪሞች</h2>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card text-dark" tabindex="0">
                        <img src="images/neurologist1.jpg" class="card-img-top" alt="Dr. Bereket Syome">
                        <div class="card-body">
                            <h5 class="card-title">Dr. Bereket Syome</h5>
                            <p class="card-text"><strong>Brain Specialist</strong></p>
                            <p>Expert in treating neurological disorders.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card text-dark" tabindex="0">
                        <img src="images/neurologist2.jpg" class="card-img-top" alt="Dr. Alamayehu Wasa">
                        <div class="card-body">
                            <h5 class="card-title">Dr. Alamayehu Wasa</h5>
                            <p class="card-text"><strong>Neurosurgeon</strong></p>
                            <p>Specialist in brain and spinal surgeries.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
        <p>Lorem ipsum dolor sit amet consectetur adipisicing elit. Voluptatum ipsa libero soluta, aliquam velit voluptate unde quasi repudiandae quaerat commodi maiores eius saepe veniam, assumenda doloremque ipsam at dignissimos ut.</p>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>