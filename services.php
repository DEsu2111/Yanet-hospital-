<?php
session_start();
require 'db_connect.php'; // Same DB connection as login.php and index.php

define('APP_NAME', 'YANET Hospital'); // Consistent app name

// Handle PDF generation
if (isset($_GET['generate_pdf']) && $_GET['generate_pdf'] == 1) {
    require_once 'fpdf.php'; // Assumes FPDF is installed in the project directory
    try {
        $pdf = new FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'Our Services - ' . APP_NAME, 0, 1, 'C');
        $pdf->Ln(10);
        $pdf->SetFont('Arial', '', 12);
        $pdf->MultiCell(0, 10, "Appointments\nBook, manage, and track your medical appointments easily.");
        $pdf->Ln(5);
        $pdf->MultiCell(0, 10, "Video Consultations\nConsult with doctors remotely, saving time and travel.");
        $pdf->Ln(5);
        $pdf->MultiCell(0, 10, "Home-to-Home Delivery\nGet medications delivered directly to your home.");
        $pdf->Ln(5);
        $pdf->MultiCell(0, 10, "Expert Doctors\nAccess professional doctors for your healthcare needs.");
        $pdf->Output('D', 'services.pdf');
        exit;
    } catch (Exception $e) {
        error_log("PDF generation error: " . $e->getMessage());
        die("Error generating PDF. Please try again later.");
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services - <?php echo APP_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Noto+Sans+Ethiopic:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        /* New CSS will be placed here */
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
        h3,
        p,
        img {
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

        .logo h2 {
            font-size: 1.5rem;
            font-weight: 500;
        }

        nav ul {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            padding: 1rem 0;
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

        .services {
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

        .services h1,
        .services h2,
        .services h3 {
            color: #1e3a8a;
            text-align: center;
            margin-bottom: 1rem;
        }

        hr {
            width: 100px;
            height: 4px;
            background: linear-gradient(to right, #2563eb, #3b82f6);
            border: none;
            margin: 1rem auto;
            border-radius: 2px;
            animation: expand 1s ease forwards;
        }

        @keyframes expand {
            to {
                transform: scaleX(1);
            }
        }

        /* Service Cards */
        .service-card {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.05);
            perspective: 1000px;
            transform-style: preserve-3d;
            animation: fadeInUp 0.8s ease forwards;
        }

        .service-card:nth-child(1) {
            animation-delay: 0.2s;
        }

        .service-card:nth-child(2) {
            animation-delay: 0.4s;
        }

        .service-card:nth-child(3) {
            animation-delay: 0.6s;
        }

        .service-card:nth-child(4) {
            animation-delay: 0.8s;
        }

        .service-card:hover {
            transform: translateY(-10px) rotateX(5deg);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .service-card img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 0.5rem;
            margin: 0 auto 1rem;
            display: block;
        }

        .service-card img:hover {
            transform: scale(1.05);
        }

        .service-card h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1e3a8a;
            margin-bottom: 1rem;
        }

        .service-card p {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }

        .service-info {
            display: none;
            background: rgba(240, 249, 255, 0.8);
            padding: 1rem;
            border-radius: 0.5rem;
            margin-top: 1rem;
        }

        .service-info.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Buttons */
        button,
        .pdf-button {
            display: block;
            margin: 0 auto;
            padding: 0.8rem 2rem;
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.2);
        }

        button:hover,
        .pdf-button:hover {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.3);
        }

        button:active,
        .pdf-button:active {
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

            .logo h2 {
                font-size: 1.2rem;
            }

            nav ul {
                flex-direction: column;
                gap: 0.5rem;
            }

            .services {
                padding: 1.5rem;
            }

            .service-card {
                padding: 1.5rem;
            }
        }

        /* Accessibility */
        a:focus,
        button:focus {
            outline: 2px solid #3b82f6;
            outline-offset: 2px;
        }
    </style>
</head>

<body class="bg-gray-100">
    <header class="bg-blue-600 text-white shadow-lg">
        <div class="container mx-auto px-4 py-4 flex flex-col items-center">
            <div class="logo">
                <img src="images/logo.jpg" alt="Yanet Hospital Logo" height="120px" width="120px" class="mb-2">
                <h1 class="text-2xl font-bold">አገልግሎቶቻችን</h1>
                <h2 class="text-xl">Our Services</h2>
            </div>
            <nav class="mt-4">
                <ul class="flex space-x-6">
                    <li><a href="index.php" class="px-2 py-1 font-semibold">Home</a></li>
                    <li><a href="appointments.php" class="px-2 py-1 font-semibold">Appointments</a></li>
                    <li><a href="contact.php" class="px-2 py-1 font-semibold">Contact</a></li>
                    <li><a href="Registration.php" class="px-2 py-1 font-semibold">Registration</a></li>
                    <li><a href="login.php" class="px-2 py-1 font-semibold">Login</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container mx-auto px-4 py-12">
        <a href="<?php echo $_SERVER['PHP_SELF']; ?>?generate_pdf=1" class="pdf-button bg-blue-600 text-white px-6 py-2 rounded-lg mb-6 mx-auto block">Download Services as PDF</a>

        <section class="services bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-semibold text-gray-800 mb-4 text-center">ቀጠሮዎች</h1>
            <hr class="border-gray-300 mb-4">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 text-center">Appointments</h2>
            <p class="text-gray-600 mb-6 text-center">Book, manage, and track your medical appointments easily.</p>
            <div class="service-card bg-gray-50 rounded-lg p-6 mb-6">
                <img src="images/yanet7.jpg" alt="Appointments" class="h-[100px] w-[100px] object-cover rounded-lg mb-4 mx-auto">
                <h3 class="text-xl font-bold text-gray-800 mb-2">Appointments</h3>
                <p class="text-gray-600 mb-4">Schedule and manage your medical appointments with ease.</p>
                <button onclick="toggleInfo('info1')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">More Info</button>
                <div id="info1" class="service-info mt-4">
                    <p class="text-gray-600 mb-2">Book, manage, and track your medical appointments easily.</p>
                    <p class="text-gray-600">Our system allows you to schedule appointments with specialists, view upcoming visits, and receive reminders to ensure you never miss a consultation.In the context of a hospital’s home delivery healthcare services, appointments for video consultancy are designed to provide patients with convenient access to expert doctors—board-certified or highly experienced physicians—from their homes. Patients typically schedule these appointments through the hospital’s telehealth platform, which may involve a secure online portal, mobile app, or phone call to the hospital’s scheduling department. For example, a patient with a chronic condition like diabetes can book a video consultation with an internal medicine specialist (representing about 25% of expert doctors) by selecting a time slot via the hospital’s website or app, often receiving a confirmation email with a link to the video call. The process begins with the patient logging into the secure platform at the scheduled time, where they connect with the doctor using a device like a smartphone or computer. During the appointment, the doctor, such as a cardiologist (about 10% of experts), reviews the patient’s medical history from hospital records, discusses symptoms, adjusts treatments, or orders tests, all via video. Pediatricians (around 15%) might meet virtually with parents to address a child’s illness, while surgeons (about 20%) conduct post-operative follow-ups, and neurologists (roughly 8%) manage conditions like epilepsy remotely. The remaining 22% of specialists, such as oncologists, provide tailored consultations, often coordinating with hospital-based nurses for in-home support if needed. Patients benefit from reduced travel, faster access to specialists, and integration with hospital systems for prescriptions or follow-ups. Hospitals ensure these appointments comply with privacy regulations like HIPAA, and patients may receive post-consultation summaries via the portal. To book, patients typically need a referral or hospital account, and technical support is often available for setup.</p>
                </div>
            </div>

            <h1 class="text-3xl font-semibold text-gray-800 mb-4 text-center">ቪዲዮ ምክክር</h1>
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 text-center">Video Consultations</h2>
            <p class="text-gray-600 mb-6 text-center">Consult with doctors remotely, saving time and travel.
                Video consultancy, in the context of hospital-based home delivery healthcare, refers to the use of secure video conferencing technology by expert doctors to provide medical consultations, diagnoses, and follow-up care to patients remotely, typically from their homes. Within a hospital framework, this involves board-certified or highly experienced physicians, such as those in internal medicine (about 25% of experts), who use hospital-affiliated telehealth platforms to manage chronic conditions like diabetes through virtual visits. Surgeons (around 20%) may conduct post-operative video check-ins, while pediatricians (roughly 15%) address childhood illnesses via hospital-supported video calls. Cardiologists (approximately 10%) monitor heart conditions remotely, and neurologists (about 8%) provide virtual care for neurological issues, all facilitated by hospital systems ensuring compliance with medical standards. The remaining 22% of specialists, like oncologists, use video consultancy to deliver tailored advice, integrating with hospital records for seamless care. This approach enhances access to expert care, reduces hospital visits, and is a key component of home delivery healthcare services. If you meant a different context or specific details (e.g., data or platforms), please let me know!
            </p>
            <div class="service-card bg-gray-50 rounded-lg p-6 mb-6">
                <img src="images/yanet12.jpg" alt="Video Consultations" class="h-[100px] w-[100px] object-cover rounded-lg mb-4 mx-auto">
                <h3 class="text-xl font-bold text-gray-800 mb-2">Video Consultations</h3>
                <p class="text-gray-600 mb-4">Connect with healthcare professionals via secure video calls.</p>
                <button onclick="toggleInfo('info2')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">More Info</button>
                <div id="info2" class="service-info mt-4">
                    <p class="text-gray-600 mb-2">Consult with doctors remotely, saving time and travel.</p>
                    <p class="text-gray-600">Our platform offers secure, high-quality video consultations, allowing you to receive expert medical advice from the comfort of your home.Video consultancy, in the context of hospital-based home delivery healthcare, refers to the use of secure video conferencing technology by expert doctors to provide medical consultations, diagnoses, and follow-up care to patients remotely, typically from their homes. Within a hospital framework, this involves board-certified or highly experienced physicians, such as those in internal medicine (about 25% of experts), who use hospital-affiliated telehealth platforms to manage chronic conditions like diabetes through virtual visits. Surgeons (around 20%) may conduct post-operative video check-ins, while pediatricians (roughly 15%) address childhood illnesses via hospital-supported video calls. Cardiologists (approximately 10%) monitor heart conditions remotely, and neurologists (about 8%) provide virtual care for neurological issues, all facilitated by hospital systems ensuring compliance with medical standards. The remaining 22% of specialists, like oncologists, use video consultancy to deliver tailored advice, integrating with hospital records for seamless care. This approach enhances access to expert care, reduces hospital visits, and is a key component of home delivery healthcare services. If you meant a different context or specific details (e.g., data or platforms), please let me know!
                        Lorem, ipsum dolor sit amet consectetur adipisicing elit. Consequuntur repellendus impedit odit autem numquam deserunt corporis, aliquid maxime quam, asperiores nihil vel, doloremque laborum obcaecati laudantium dolores similique ratione fugiat!
                    </p>
                </div>
            </div>

            <h1 class="text-3xl font-semibold text-gray-800 mb-4 text-center">ቤት - ለቤት ማድረስ</h1>
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 text-center">Home-to-Home Delivery</h2>
            <p class="text-gray-600 mb-6 text-center">Get medications delivered directly to your home for convenience.</p>
            <div class="service-card bg-gray-50 rounded-lg p-6 mb-6">
                <img src="images/yanet8.jpg" alt="Home-to-Home Delivery" class="h-[100px] w-[100px] object-cover rounded-lg mb-4 mx-auto">
                <h3 class="text-xl font-bold text-gray-800 mb-2">Home-to-Home Delivery</h3>
                <p class="text-gray-600 mb-4">Receive your prescribed medications at your doorstep.</p>
                <button onclick="toggleInfo('info3')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">More Info</button>
                <div id="info3" class="service-info mt-4">
                    <p class="text-gray-600 mb-2">Get medications delivered directly to your home for convenience.</p>
                    <p class="text-gray-600">Our reliable delivery service ensures your medications are delivered promptly and securely, saving you trips to the pharmacy.
                        Expert doctors, defined as board-certified or highly experienced physicians, contribute to home delivery healthcare services within a hospital context, primarily through hospital-affiliated telemedicine and home health programs, with their involvement varying by specialty. Approximately 25% of these experts are from internal medicine, providing remote consultations and follow-up care for chronic conditions like hypertension or diabetes, often coordinated through hospital telehealth platforms. Surgeons, comprising about 20%, participate less frequently, focusing on post-discharge virtual check-ins for surgical patients managed by hospital outreach programs. Pediatricians, around 15%, deliver virtual care for children, addressing acute illnesses through hospital-supported telehealth systems. Cardiologists, making up roughly 10%, utilize hospital-integrated remote monitoring for heart patients, ensuring continuity of care at home. Neurologists, at about 8%, support home-based care for neurological conditions like stroke recovery through hospital-organized virtual visits. The remaining 22% include specialists such as oncologists and pulmonologists, who leverage hospital infrastructure to provide tailored home care solutions, often combining telehealth with in-home nursing support. These proportions are illustrative, reflecting how hospital-based home delivery services draw on specialized expertise to extend care beyond traditional settings. If you have a specific dataset or different context in mind, please clarify for a more targeted response.
                    </p>
                </div>
            </div>

            <h1 class="text-3xl font-semibold text-gray-800 mb-4 text-center">ዶክተሮች</h1>
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 text-center">Expert Doctors</h2>
            <p class="text-gray-600 mb-6 text-center">Access a network of professional doctors for your healthcare needs.</p>
            <div class="service-card bg-gray-50 rounded-lg p-6 mb-6">
                <img src="images/yanet3.jpg" alt="Expert Doctors" class="h-[100px] w-[100px] object-cover rounded-lg mb-4 mx-auto">
                <h3 class="text-xl font-bold text-gray-800 mb-2">Expert Doctors</h3>
                <p class="text-gray-600 mb-4">Consult with highly qualified medical professionals.</p>
                <button onclick="toggleInfo('info4')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">More Info</button>
                <div id="info4" class="service-info mt-4">
                    <p class="text-gray-600 mb-2">Access a network of professional doctors for your healthcare needs.</p>
                    <p class="text-gray-600">Our team of experienced doctors provides personalized care, ensuring you receive the best treatment for your health concerns.
                        The representation of expert doctors in the U.S., defined as board-certified or highly experienced physicians, varies significantly by medical specialty. Based on general trends from physician workforce data, internal medicine constitutes the largest group, accounting for approximately 25% of expert doctors, due to its broad scope and high demand in primary care and subspecialties. Surgery follows closely, representing about 20% of experts, driven by the need for skilled professionals in areas like orthopedics and general surgery. Pediatrics makes up roughly 15%, reflecting the steady demand for child healthcare specialists. Cardiology, a highly specialized field, comprises about 10% of expert doctors, while neurology, a smaller but critical specialty, accounts for around 8%. The remaining 22% are distributed across other specialties, such as oncology, radiology, and anesthesiology, which collectively form a diverse group of expertise. These proportions are illustrative and may vary depending on specific criteria for "expert" and the data source, but they highlight the uneven distribution of specialized medical professionals across fields. If you have a specific dataset or context in mind, please clarify, and I can provide a more tailored description.</p>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-blue-600 text-white text-center py-4">
        <p>© <?php echo date('Y'); ?> Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script>
        function toggleInfo(id) {
            var info = document.getElementById(id);
            info.classList.toggle('active');
        }
    </script>
</body>

</html>