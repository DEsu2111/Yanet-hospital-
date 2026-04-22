<?php
session_start();
require 'db_connect.php';

// Fetch notification count for logged-in user
$notification_count = 0;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as unread FROM notifications WHERE receiver_id = :user_id AND is_read = FALSE");
        $stmt->execute(['user_id' => $_SESSION['user_id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $notification_count = $result['unread'];
    } catch (PDOException $e) {
        error_log("Notification fetch error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Hospital Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <link rel="stylesheet" href="node_modules/bootstrap/dist/css/bootstrap.min.css">
    <script src="node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</head>

<body>
    <header>
        <div class="logo">
            <img src="images/logo.jpg" height="100px" width="100px" alt="Yanet Hospital Logo">
            <h1>YANET Hospital</h1>
        </div>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="appointments.php">Appointments</a></li>
                <li><a href="blog.php">Blog</a></li>
                <li><a href="login.php" class="login-btn">Login</a></li>
            </ul>
        </nav>
        <!-- <div class="search-container">
            <input type="text" id="doctor-search" placeholder="Search Doctor..." onkeyup="searchDoctor()">
            <button><i class="fas fa-search"></i></button>
        </div>
        <div class="notification-bell">
            <i class="fas fa-bell"></i>
            <span class="notification-count"><?php echo $notification_count; ?></span>
        </div> -->
    </header>

    <section class="services">
        <h2>ወደ YANET ሆስፒታል እንኳን በደህና መጡ!</h2>
        <hr><br>
        <h1>Welcome To YANET Hospital!</h1>
        <h4>ስለ እኛ</h4><br>
        <h4>About Us</h4>
        <div class="service-cards">
            <div class="card">
                <img src="images/yanet4.jpg" alt="Specialists" class="service-img">
                <h3>ስፔሻሊስቶች</h3><br>
                <h3>Specialists</h3>
                <p>Doctors, Laboratory Technicians, and services.</p>
                <a href="About/Specialists.php" class="btn btn-primary btn-lg">See More</a>
            </div>
            <div class="card">
                <img src="images/yanet1.jpg" alt="Our Locations" class="service-img">
                <h3>የእኛ ቦታዎች</h3><br>
                <h3>Our Locations</h3>
                <p>Consult with doctors remotely, saving time and travel.</p>
                <a href="About/ouer-location.php" class="btn btn-primary btn-lg">See More</a>
            </div>
            <div class="card">
                <img src="images/yanet17.jpg" alt="Special Offer" class="service-img">
                <h3>ልዩ ቅናሽ</h3><br>
                <h3>Special Offer</h3>
                <p>Get medications delivered directly to your home for convenience.</p>
                <a href="About/Special-offer.php" class="btn btn-primary btn-lg">See More</a>
            </div>
            <div class="card">
                <img src="images/yanet8.jpg" alt="Gallery" class="service-img">
                <h3>Gallery</h3>
                <p>Access a network of professional doctors for your healthcare needs.</p>
                <a href="About/gallary.php" class="btn btn-primary btn-lg">See More</a>
            </div>
        </div>

        <div class="about-us">
            <h3>About Us</h3><br>
            <h4>ስለ እኛ</h4><br>
            <p class="about">
                ወደ YANET ሆስፒታል እኳን በደህና መጡ!<br><br>
                <hr>
            <h4>Welcome to Yanet Hospital</h4>
            Your Trusted Partner in Advanced Healthcare
            At Yanet Hospital, we are dedicated to delivering exceptional medical care with
            compassion and cutting-edge technology.
            Located in the heart of Hawassa, Ethiopia,
            our hospital stands as a beacon of hope and healing,
            serving the community with a commitment to excellence and patient-centered care.<br><br>
            <h5>Why Choose Yanet Hospital?</h5><br>
            <hr>
            Comprehensive Medical Services: From routine check-ups to complex
            diagnostics and treatments, we provide a full spectrum of healthcare services under one roof.
            State-of-the-Art Diagnostics: Equipped with the latest MRI, CT scans,
            digital X-rays, ultrasound, and advanced laboratory facilities for accurate and timely diagnoses.
            Specialized Medical Teams: Our team of experienced doctors, specialists, and
            compassionate healthcare professionals are dedicated to your well-being.
            24/7 Emergency Care and Ambulance Services: Rapid response emergency services
            available around the clock to ensure your safety and peace of mind.
            Community-Centric Approach: We believe in giving back. Every year, during
            the 13th month of the Ethiopian calendar, we offer free services to eligible individuals.<br><br>
            <h5>Our Vision</h5><br>
            <hr>
            To be the most trusted and preferred healthcare provider in the Horn
            of Africa by 2026. We are committed to innovation, integrity, and excellence in every aspect of patient care.<br><br>
            <h5>Our Services</h5><br>
            <hr>
            Diagnostic Imaging: Advanced MRI, CT scans, digital X-rays, and ultrasound.
            Laboratory Services: Comprehensive diagnostic and pathology tests.
            Endoscopy and Colonoscopy: Minimally invasive procedures for accurate gastrointestinal diagnostics.
            Specialized Care Units: Including internal medicine, pediatrics, cardiology, gynecology, and more.
            Pharmacy and Medication Delivery: Accessible and reliable pharmacy services with home delivery options.
            Convenient Access and Contact
            Located on the road to Loke in Hawassa, our facility is easily accessible and designed to provide a comfortable and welcoming environment for patients and visitors alike.<br>
            <h5>Our Branches and Locations</h5><br>
            <hr>
            We are proud to serve the community with three convenient locations across Hawassa:<br>
            <h6>Yanet Hospital #1</h6><br>Yanet Hospital #1 – Located in the heart of Hawassa, providing full-service healthcare with specialized departments and state-of-the-art diagnostics.
            <h6>Yanet Hospital #2</h6><br>Yanet Hospital #2 – Strategically positioned for easy access, this branch offers comprehensive medical services with a focus on internal medicine and emergency care.
            <h6>Yanet Hospital #3</h6><br> – Our newest facility, equipped with advanced medical technology, specializing in diagnostic imaging and outpatient services.
            Contact Us Today:
            📞 +251 90 477 6464
            📧 info@liyanahealthcare.com.et
            Experience healthcare that cares. Choose Yanet Hospital – Where Compassion Meets Excellence.
            </p><br>
            <button class="button"><a href="Regestteration.php">Registration</a></button>
            <p>Hearts plus minds for healthcare.</p><br>
            <h2>Working For You</h2>
            <p>
                We give service 24/7, 365 days a year and on the 13th month
                we give free service for those eligible for it. We do everything
                possible to create a true partnership as we strive for diagnostic
                certainty. We are responsive to our patients’ needs and proactive in
                our relationships with referring physicians.
            </p>
            <button class="button"><a href="contact.php">Contact</a></button>
        </div>
    </section>

    <div class="container">
        <ul class="pager font-weight-bold text-monospace text-center">
            <button type="button" class="btn btn-secondary">Previous</button>
            <button type="button" class="btn btn-secondary">Next</button>
        </ul>
    </div>

    <section class="stats-section">
        <h3>Our Community</h3>
        <div class="stats-container">
            <div class="stat">
                <span id="membersCounter">0</span>
                Members
            </div>
            <div class="stat">
                <span id="followersCounter">0</span>
                Followers
            </div>
        </div>
    </section>

    <footer>
        <div class="footer-container">
            <div class="nav-section">
                <input type="checkbox" id="nav-toggle" aria-hidden="true">
                <label for="nav-toggle" class="nav-toggle">Quick Links</label>
                <div class="nav-links" id="navLinks">
                    <a href="index.php">Home</a>
                    <a href="services.php">Services</a>
                    <a href="appointments.php">Appointments</a>
                    <a href="blog.php">Blog</a>
                    <a href="login.php">Login</a>
                    <a href="Regestteration.php" class="highlight-link">Registration</a>
                    <a href="contact.php" class="highlight-link">Contact</a>
                </div>
            </div>
            <div class="contact-section">
                <h4>Contact Info</h4>
                <p><i class="fas fa-map-marker-alt mr-2"></i> Road to Loke, Hawassa, Ethiopia</p>
                <p><i class="fas fa-phone-alt mr-2"></i> <a href="tel:+251904776464">+251 90 477 6464</a></p>
                <p><i class="fas fa-envelope mr-2"></i>.Concurrent User Sessions: <a href="mailto:info@liyanahealthcare.com.et">info@liyanahealthcare.com.et</a></p>
                <p><i class="fab fa-telegram-plane mr-2"></i> <a href="https://t.me/yanethospital" target="_blank">@YanetHospital</a></p>
            </div>
            <div class="social-section">
                <h4>Follow Us</h4>
                <div class="social-icons">
                    <a href="https://facebook.com/yanethospital" target="_blank"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://twitter.com/yanethospital" target="_blank"><i class="fab fa-twitter"></i></a>
                    <a href="https://instagram.com/yanethospital" target="_blank"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            <div class="newsletter-section">
                <h4>Subscribe to Our Newsletter</h4>
                <div class="newsletter-form">
                    <input type="email" id="newsletterEmail" placeholder="Enter your email" required>
                    <button onclick="subscribeNewsletter()">Subscribe</button>
                </div>
                <div id="subscribeMessage" class="subscribe-message"></div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2025 YANET. All rights reserved.</p>
            <p>Hawassa, Ethiopia</p>
        </div>
    </footer>

    <script>
        function searchDoctor() {
            let input = document.getElementById('doctor-search').value;
            let filter = input.toUpperCase();
            let cards = document.querySelectorAll('.card');
            cards.forEach(function(card) {
                let title = card.querySelector('h3').textContent;
                if (title.toUpperCase().indexOf(filter) > -1) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function toggleNavLinks() {
            const navLinks = document.getElementById('navLinks');
            navLinks.classList.toggle('active');
        }

        function startCounter(elementId, target, duration) {
            let current = 0;
            const increment = target / (duration / 50);
            const counter = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(counter);
                }
                document.getElementById(elementId).textContent = Math.floor(current).toLocaleString();
            }, 50);
        }

        const statsSection = document.querySelector('.stats-section');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    startCounter('membersCounter', 100000, 2000);
                    startCounter('followersCounter', 75000, 2000);
                    observer.unobserve(statsSection);
                }
            });
        }, {
            threshold: 0.5
        });

        observer.observe(statsSection);

        function subscribeNewsletter() {
            const emailInput = document.getElementById('newsletterEmail');
            const messageDiv = document.getElementById('subscribeMessage');
            const email = emailInput.value.trim();

            if (!email) {
                messageDiv.textContent = "Please enter an email address.";
                messageDiv.style.color = "#ff6666";
                return;
            }

            if (!email.includes('@')) {
                messageDiv.textContent = "Please enter a valid email address.";
                messageDiv.style.color = "#ff6666";
                return;
            }

            messageDiv.textContent = "Subscribed successfully!";
            messageDiv.style.color = "#66ff66";
            emailInput.value = '';
        }
    </script>
</body>

</html>