<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

// Configuration
define('APP_NAME', 'YANET Hospital');
define('DEBUG_LOG', 'debug.log');

// Database connection
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require 'db_connect.php';

// Log session details
file_put_contents(DEBUG_LOG, "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Restrict access to super_admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    file_put_contents(DEBUG_LOG, "Redirecting to login.php due to invalid role: " . ($_SESSION['role'] ?? 'none') . "\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Fetch user counts by role for different time periods
try {
    $roles = ['super_admin', 'admin', 'reception', 'doctor'];
    $counts = [
        'daily' => array_fill_keys($roles, 0),
        'weekly' => array_fill_keys($roles, 0),
        'monthly' => array_fill_keys($roles, 0),
        'overall' => array_fill_keys($roles, 0)
    ];

    $queries = [
        'daily' => "SELECT role, COUNT(*) as count FROM users WHERE role IN (:roles) AND DATE(created_at) = CURDATE() GROUP BY role",
        'weekly' => "SELECT role, COUNT(*) as count FROM users WHERE role IN (:roles) AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1) GROUP BY role",
        'monthly' => "SELECT role, COUNT(*) as count FROM users WHERE role IN (:roles) AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) GROUP BY role",
        'overall' => "SELECT role, COUNT(*) as count FROM users WHERE role IN (:roles) GROUP BY role"
    ];

    foreach ($queries as $period => $sql) {
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':roles', implode(',', $roles), PDO::PARAM_STR);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($results as $row) {
            if (in_array($row['role'], $roles)) {
                $counts[$period][$row['role']] = (int)$row['count'];
            }
        }
    }
} catch (PDOException $e) {
    file_put_contents(DEBUG_LOG, "Error fetching user counts: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Error fetching user counts: " . htmlspecialchars($e->getMessage()));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Statistics - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* General Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: all 0.3s ease-in-out;
        }

        body {
            font-family: 'Poppins', -apple-system, sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            color: #1f2937;
            line-height: 1.8;
            scroll-behavior: smooth;
            overflow-x: hidden;
        }

        /* CSS Variables */
        :root {
            --primary-bg: #f0f9ff;
            --sidebar-bg: #1a3556;
            --accent-color: #2563eb;
            --text-color: #ffffff;
            --card-bg: #ffffff;
            --shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
            --border-radius: 12px;
            --transition: all 0.3s ease;
            --hover-scale: scale(1.03);
            --chart-colors: #FF6384, #36A2EB, #FFCE56, #4BC0C0;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100%;
            background: linear-gradient(135deg, var(--sidebar-bg) 0%, #2a4869 100%);
            color: var(--text-color);
            padding: 1.5rem 0;
            z-index: 1000;
            box-shadow: 3px 0 10px rgba(0, 0, 0, 0.2);
            animation: slideInLeft 0.8s ease-out;
        }

        @keyframes slideInLeft {
            from {
                transform: translateX(-100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .sidebar .logo {
            text-align: center;
            padding: 1rem;
        }

        .sidebar img {
            border-radius: 50%;
            border: 2px solid var(--text-color);
            transition: transform 0.5s ease;
        }

        .sidebar img:hover {
            transform: rotate(360deg);
        }

        .sidebar h4 {
            font-size: 1.3rem;
            font-weight: 600;
            margin: 0.75rem 0;
            background: linear-gradient(to right, #fff, #e0e7ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar ul li {
            padding: 0.5rem 1.5rem;
        }

        .sidebar ul li a {
            color: var(--text-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 1.1rem;
            position: relative;
        }

        .sidebar ul li a i {
            margin-right: 0.75rem;
            font-size: 1.2rem;
        }

        .sidebar ul li a::before {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 0;
            height: 2px;
            background: var(--text-color);
            transition: width 0.3s ease;
        }

        .sidebar ul li a:hover::before,
        .sidebar ul li a:focus::before {
            width: 100%;
        }

        .sidebar ul li a:hover,
        .sidebar ul li a:focus {
            background: var(--accent-color);
            transform: translateX(8px);
        }

        /* Toggle Button */
        .toggle-btn {
            display: none;
            position: fixed;
            top: 1.5rem;
            left: 1.5rem;
            z-index: 1100;
            background: var(--accent-color);
            color: var(--text-color);
            border: none;
            padding: 0.75rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.2rem;
        }

        .toggle-btn:hover {
            background: #1e40af;
            transform: rotate(180deg);
        }

        /* Main Content */
        .content {
            margin-left: 260px;
            padding: 2rem 1.5rem;
            min-height: 100vh;
            animation: fadeInUp 1s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
        }

        /* Headings */
        h2,
        h3 {
            color: var(--sidebar-bg);
            font-weight: 600;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        /* Chart Section */
        .chart-section {
            background: var(--card-bg);
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 2.5rem;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .chart-section:hover {
            transform: var(--hover-scale);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            font-size: 1.4rem;
            margin: 0;
        }

        .chart-controls {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .chart-type {
            padding: 0.5rem;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #f9fafb;
            font-size: 0.9rem;
            cursor: pointer;
        }

        .chart-type:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 8px rgba(37, 99, 235, 0.2);
            outline: none;
        }

        .chart-container {
            position: relative;
            height: 350px;
            width: 100%;
            background: #f9fafb;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .chart-container canvas {
            max-height: 100%;
            max-width: 100%;
        }

        /* Button Styles */
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 2rem;
            font-weight: 500;
            border: none;
            position: relative;
            overflow: hidden;
            z-index: 1;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--sidebar-bg) 100%);
            color: var(--text-color);
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--sidebar-bg) 0%, var(--accent-color) 100%);
            z-index: -1;
            opacity: 0;
        }

        .btn-primary:hover::before {
            opacity: 1;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.3);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--sidebar-bg) 0%, #2a4869 100%);
            color: var(--text-color);
            padding: 2rem;
            margin-top: 3rem;
            border-top: 3px solid var(--accent-color);
        }

        .footer-container {
            max-width: 1280px;
            margin: 0 auto;
            text-align: center;
            font-size: 1rem;
        }

        footer p {
            margin: 0.5rem 0;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                width: 220px;
                transform: translateX(-220px);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .content {
                margin-left: 0;
            }

            .toggle-btn {
                display: block;
            }

            .container {
                padding: 0 1rem;
            }

            .chart-section {
                padding: 1.5rem;
            }

            .chart-container {
                height: 280px;
            }

            .chart-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .chart-controls {
                width: 100%;
                justify-content: space-between;
            }

            .chart-type,
            .download-chart {
                flex: 1;
            }
        }

        @media (max-width: 576px) {
            .chart-container {
                height: 250px;
            }

            .chart-header h3 {
                font-size: 1.2rem;
            }

            .sidebar img {
                height: 60px;
                width: 60px;
            }

            .sidebar h4 {
                font-size: 1.1rem;
            }

            .sidebar ul li a {
                font-size: 1rem;
            }
        }

        /* Accessibility */
        a:focus,
        button:focus,
        select:focus {
            outline: 3px solid var(--accent-color);
            outline-offset: 2px;
        }

        .sidebar ul li a:focus {
            background: var(--accent-color);
            transform: translateX(8px);
        }

        /* Chart.js Customizations */
        .chartjs-render-monitor {
            animation: fadeIn 0.5s ease;
        }

        .chartjs-legend {
            margin-top: 1rem;
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .chartjs-legend li {
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            color: #1f2937;
            cursor: pointer;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            transition: background 0.2s ease;
        }

        .chartjs-legend li:hover {
            background: rgba(37, 99, 235, 0.1);
        }

        .chartjs-legend li span {
            width: 16px;
            height: 16px;
            display: inline-block;
            margin-right: 0.5rem;
            border-radius: 50%;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <button class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
    <div class="sidebar" id="sidebar">
        <div class="logo">
            <img src="images/yanet2.jpg" height="80" width="80" alt="YANET Hospital Logo">
            <h4><?php echo htmlspecialchars(APP_NAME); ?></h4>
        </div>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="super-admin/user-management.php"><i class="fas fa-users"></i> User Statistics</a></li>
            <li><a href="super-admin/appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
            <li><a href="super-admin/notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
            <li><a href="super-admin/consultations.php"><i class="fas fa-stethoscope"></i> Consultations</a></li>
            <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="super-admin/settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <main class="content">
        <div class="container">
            <h2>User Statistics by Role</h2>

            <!-- Chart Sections -->
            <?php $periods = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'overall' => 'Overall']; ?>
            <?php foreach ($periods as $period => $title): ?>
                <div class="chart-section" data-period="<?php echo $period; ?>">
                    <div class="chart-header">
                        <h3><?php echo $title; ?> User Registrations</h3>
                        <div class="chart-controls">
                            <select class="chart-type">
                                <option value="pie">Pie</option>
                                <option value="doughnut">Doughnut</option>
                                <option value="bar">Bar</option>
                            </select>
                            <button class="btn btn-primary btn-sm download-chart"><i class="fas fa-download"></i> Download</button>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="<?php echo $period; ?>Chart"></canvas>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="footer-container">
            <p>© <?php echo date('Y'); ?> <?php echo htmlspecialchars(APP_NAME); ?>. All rights reserved.</p>
            <p>Hawassa, Ethiopia</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // Chart configuration
        const counts = <?php echo json_encode($counts, JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const roles = ['Super Admin', 'Admin', 'Reception', 'Doctor'];
        const colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0'];

        // Chart instances
        const charts = {};

        // Create or update chart
        function createChart(period, type = 'pie') {
            const ctx = document.getElementById(`${period}Chart`).getContext('2d');
            if (charts[period]) {
                charts[period].destroy();
            }

            charts[period] = new Chart(ctx, {
                type: type,
                data: {
                    labels: roles,
                    datasets: [{
                        data: [
                            counts[period]['super_admin'],
                            counts[period]['admin'],
                            counts[period]['reception'],
                            counts[period]['doctor']
                        ],
                        backgroundColor: colors,
                        borderColor: '#fff',
                        borderWidth: 2,
                        hoverOffset: 20
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: {
                                    size: 14
                                },
                                padding: 20,
                                usePointStyle: true
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    let value = context.raw || 0;
                                    let total = context.dataset.data.reduce((sum, val) => sum + val, 0);
                                    let percentage = total ? ((value / total) * 100).toFixed(1) : 0;
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    },
                    animation: {
                        duration: 1000,
                        easing: 'easeOutQuart'
                    },
                    onClick: (event, elements) => {
                        if (elements.length) {
                            const index = elements[0].index;
                            alert(`Selected: ${roles[index]} - ${counts[period][roles[index].toLowerCase().replace(' ', '_')]} users`);
                        }
                    }
                }
            });
        }

        // Initialize charts
        ['daily', 'weekly', 'monthly', 'overall'].forEach(period => {
            createChart(period);
        });

        // Chart type switcher
        document.querySelectorAll('.chart-type').forEach(select => {
            select.addEventListener('change', (e) => {
                const section = e.target.closest('.chart-section');
                const period = section.dataset.period;
                createChart(period, e.target.value);
            });
        });

        // Download chart
        document.querySelectorAll('.download-chart').forEach(button => {
            button.addEventListener('click', (e) => {
                const section = e.target.closest('.chart-section');
                const period = section.dataset.period;
                const canvas = document.getElementById(`${period}Chart`);
                const link = document.createElement('a');
                link.href = canvas.toDataURL('image/png');
                link.download = `${period}_user_statistics.png`;
                link.click();
            });
        });
    </script>
</body>

</html>