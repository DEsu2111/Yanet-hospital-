<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
if (!file_exists('../db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery - Yanet Hospital</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Noto+Sans+Ethiopic:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: all 0.3s ease-in-out;
        }

        body {
            font-family: 'Poppins', 'Noto Sans Ethiopic', sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            color: #333;
            line-height: 1.8;
            scroll-behavior: smooth;
        }

        /* Non-Interactive Elements */
        h1,
        h2,
        p,
        img,
        .caption {
            pointer-events: none;
            user-select: none;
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

        /* Main Section */
        main {
            padding: 4rem 2rem;
        }

        section {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(240, 249, 255, 0.9) 100%);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            padding: 3rem;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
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

        section h1 {
            font-size: 2.5rem;
            font-weight: 600;
            color: #1e3a8a;
            text-align: center;
            margin-bottom: 2rem;
        }

        /* Gallery Grid */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            max-height: 80vh;
            overflow-y: auto;
            padding: 1rem;
        }

        .gallery-item {
            position: relative;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transform-style: preserve-3d;
            perspective: 1000px;
            cursor: pointer;
            animation: fadeInUp 0.8s ease forwards;
        }

        .gallery-item:nth-child(1) {
            animation-delay: 0.1s;
        }

        .gallery-item:nth-child(2) {
            animation-delay: 0.2s;
        }

        .gallery-item:nth-child(3) {
            animation-delay: 0.3s;
        }

        .gallery-item:nth-child(4) {
            animation-delay: 0.4s;
        }

        .gallery-item:nth-child(5) {
            animation-delay: 0.5s;
        }

        .gallery-item:nth-child(6) {
            animation-delay: 0.6s;
        }

        .gallery-item:nth-child(7) {
            animation-delay: 0.7s;
        }

        .gallery-item:nth-child(8) {
            animation-delay: 0.8s;
        }

        .gallery-item:nth-child(9) {
            animation-delay: 0.9s;
        }

        .gallery-item:nth-child(10) {
            animation-delay: 1.0s;
        }

        .gallery-item:nth-child(11) {
            animation-delay: 1.1s;
        }

        .gallery-item:nth-child(12) {
            animation-delay: 1.2s;
        }

        .gallery-item:nth-child(13) {
            animation-delay: 1.3s;
        }

        .gallery-item:nth-child(14) {
            animation-delay: 1.4s;
        }

        .gallery-item:nth-child(15) {
            animation-delay: 1.5s;
        }

        .gallery-item:nth-child(16) {
            animation-delay: 1.6s;
        }

        .gallery-item:nth-child(17) {
            animation-delay: 1.7s;
        }

        .gallery-item:nth-child(18) {
            animation-delay: 1.8s;
        }

        .gallery-item:hover {
            transform: translateY(-10px) rotateX(5deg);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .gallery-item:focus {
            outline: 2px solid #3b82f6;
            outline-offset: 2px;
        }

        .gallery-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 1rem;
        }

        .gallery-item:hover img {
            transform: scale(1.1);
        }

        .caption {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.7) 0%, rgba(30, 64, 175, 0.7) 100%);
            color: white;
            padding: 0.8rem;
            text-align: center;
            opacity: 0;
            transform: translateY(100%);
            border-bottom-left-radius: 1rem;
            border-bottom-right-radius: 1rem;
        }

        .gallery-item:hover .caption {
            opacity: 1;
            transform: translateY(0);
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

            nav ul {
                flex-direction: column;
                gap: 0.5rem;
            }

            section {
                padding: 1.5rem;
            }

            .gallery-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 1rem;
            }
        }

        /* Accessibility */
        a:focus,
        .gallery-item:focus {
            outline: 2px solid #3b82f6;
            outline-offset: 2px;
        }
    </style>
</head>

<body>
    <header>
        <div class="container mx-auto px-4 py-4 flex flex-col items-center">
            <div class="logo">
                <img src="images/yanet7.jpg" alt="Yanet Hospital Logo" height="120px" width="120px">
                <h1>YANET ሆስፒታል | Yanet Hospital</h1>
            </div>
            <nav class="mt-4">
                <ul class="flex space-x-6">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="blog.php">Blog</a></li>
                    <li><a href="gallery.php">Gallery</a></li>
                    <li><a href="login.php"><?php echo isset($_SESSION['user_id']) ? 'Logout' : 'Login'; ?></a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container mx-auto px-4 py-12">
        <section class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-semibold text-gray-800 mb-6 text-center">Gallery - Yanet Hospital | ጋለሪ - ያኔት ሆስፒታል</h1>
            <div class="gallery-grid" id="gallery">
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet4.jpg" data-lightbox="gallery" data-title="Yanet Hospital Facility">
                        <img src="images/yanet4.jpg" alt="Yanet Hospital Facility" class="lazy" loading="lazy">
                        <div class="caption">Yanet Hospital Facility</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet6.jpg" data-lightbox="gallery" data-title="Medical Equipment">
                        <img src="images/yanet6.jpg" alt="Medical Equipment" class="lazy" loading="lazy">
                        <div class="caption">Medical Equipment</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet7.jpg" data-lightbox="gallery" data-title="Patient Care Unit">
                        <img src="images/yanet7.jpg" alt="Patient Care Unit" class="lazy" loading="lazy">
                        <div class="caption">Patient Care Unit</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet8.jpg" data-lightbox="gallery" data-title="Surgical Room">
                        <img src="images/yanet8.jpg" alt="Surgical Room" class="lazy" loading="lazy">
                        <div class="caption">Surgical Room</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet9.jpg" data-lightbox="gallery" data-title="Hospital Staff">
                        <img src="images/yanet9.jpg" alt="Hospital Staff" class="lazy" loading="lazy">
                        <div class="caption">Hospital Staff</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet11.jpg" data-lightbox="gallery" data-title="Outpatient Department">
                        <img src="images/yanet11.jpg" alt="Outpatient Department" class="lazy" loading="lazy">
                        <div class="caption">Outpatient Department</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet12.jpg" data-lightbox="gallery" data-title="Emergency Services">
                        <img src="images/yanet12.jpg" alt="Emergency Services" class="lazy" loading="lazy">
                        <div class="caption">Emergency Services</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet13.jpg" data-lightbox="gallery" data-title="Pharmacy">
                        <img src="images/yanet13.jpg" alt="Pharmacy" class="lazy" loading="lazy">
                        <div class="caption">Pharmacy</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet15.jpg" data-lightbox="gallery" data-title="Diagnostic Lab">
                        <img src="images/yanet15.jpg" alt="Diagnostic Lab" class="lazy" loading="lazy">
                        <div class="caption">Diagnostic Lab</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet16.jpg" data-lightbox="gallery" data-title="Rehabilitation Center">
                        <img src="images/yanet16.jpg" alt="Rehabilitation Center" class="lazy" loading="lazy">
                        <div class="caption">Rehabilitation Center</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet17.jpg" data-lightbox="gallery" data-title="Maternity Ward">
                        <img src="images/yanet17.jpg" alt="Maternity Ward" class="lazy" loading="lazy">
                        <div class="caption">Maternity Ward</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet18.jpg" data-lightbox="gallery" data-title="Pediatric Care">
                        <img src="images/yanet18.jpg" alt="Pediatric Care" class="lazy" loading="lazy">
                        <div class="caption">Pediatric Care</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet19.jpg" data-lightbox="gallery" data-title="Cardiology Unit">
                        <img src="images/yanet19.jpg" alt="Cardiology Unit" class="lazy" loading="lazy">
                        <div class="caption">Cardiology Unit</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet20.jpg" data-lightbox="gallery" data-title="Intensive Care Unit">
                        <img src="images/yanet20.jpg" alt="Intensive Care Unit" class="lazy" loading="lazy">
                        <div class="caption">Intensive Care Unit</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet21.jpg" data-lightbox="gallery" data-title="Radiology Department">
                        <img src="images/yanet21.jpg" alt="Radiology Department" class="lazy" loading="lazy">
                        <div class="caption">Radiology Department</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet22.jpg" data-lightbox="gallery" data-title="Hospital Exterior">
                        <img src="images/yanet22.jpg" alt="Hospital Exterior" class="lazy" loading="lazy">
                        <div class="caption">Hospital Exterior</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet23.jpg" data-lightbox="gallery" data-title="Waiting Area">
                        <img src="images/yanet23.jpg" alt="Waiting Area" class="lazy" loading="lazy">
                        <div class="caption">Waiting Area</div>
                    </a>
                </div>
                <div class="gallery-item" tabindex="0">
                    <a href="images/yanet25.jpg" data-lightbox="gallery" data-title="Community Outreach">
                        <img src="images/yanet25.jpg" alt="Community Outreach" class="lazy" loading="lazy">
                        <div class="caption">Community Outreach</div>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-blue-600 text-white text-center py-4">
        <p>© 2025 Yanet Hospital. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <script>
        // Lazy load images
        document.addEventListener('DOMContentLoaded', () => {
            const lazyImages = document.querySelectorAll('img.lazy');
            const observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.src; // Already set, just triggering load
                        observer.unobserve(img);
                    }
                });
            });
            lazyImages.forEach(img => observer.observe(img));
        });
    </script>
</body>

</html>