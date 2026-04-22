<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require 'db_connect.php'; // Assuming in root

// Generate CSRF token (for future form security)
if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $username = $_POST['username'];
  $password = $_POST['password'];

  try {
    // Query users table with username only
    $stmt = $conn->prepare("SELECT user_id, username, password, role FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
      // Check password (handles both hashed and plain text)
      if (password_verify($password, $user['password']) || ($user['password'] === $password && preg_match('/^[0-9]{6,}$/', $password))) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];

        // Redirect to appropriate dashboard based on role
        switch ($user['role']) {
          case 'super_admin':
            include 'login/super_admin_dashboard.php';
            exit;
          case 'admin':
            include 'login/admin_dashboard.php';
            exit;
          case 'reception':
            include 'login/reception_dashboard.php';
            exit;
          case 'doctor':
            include 'login/doctor_dashboard.php';
            exit;
          case 'patient':
            include 'login/patient_dashboard.php';
            exit;
          default:
            $error = "Invalid role detected.";
            $error_type = "Role Error";
        }
      } else {
        $error = "Invalid password. Must match the stored password and be a number with at least 6 digits.";
        $error_type = "Authentication Error";
      }
    } else {
      $error = "Invalid username. No matching user found.";
      $error_type = "Authentication Error";
    }
  } catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $error_type = "Database Error";
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Hospital Management System</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      transition: all 0.3s ease-in-out;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.96) 0%, rgba(255, 255, 255, 1) 100%);
      color: #333;
      line-height: 1.8;
      scroll-behavior: smooth;
    }

    h1,
    h2,
    h3,
    p,
    img {
      pointer-events: none;
      user-select: none;
    }

    header {
      background: linear-gradient(135deg, rgba(12, 50, 133, 1) 0%, rgba(178, 177, 182, 1) 100%);
      color: white;
      padding: 1.5rem 2rem;
      text-align: center;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      animation: headerSlideDown 0.16s ease-out;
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
      font-weight: 700;
      background: linear-gradient(to right, #fff, rgb(75, 75, 75));
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .logo h3 {
      font-size: 1.2rem;
      font-weight: 500;
    }

    nav ul {
      list-style: none;
      padding: 1rem 0;
      display: flex;
      justify-content: center;
      gap: 1.5rem;
    }

    nav ul li {
      display: inline;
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

    .login-container {
      width: 90%;
      max-width: 500px;
      margin: 4rem auto;
      padding: 2rem;
      background: linear-gradient(135deg, rgb(92, 91, 91) 0%, rgba(121, 121, 121, 0.99) 100%);
      backdrop-filter: blur(10px);
      border-radius: 1rem;
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
      animation: fadeInUp 0.8s ease;
    }

    .login-container h2 {
      text-align: center;
      margin-bottom: 1.5rem;
      color: #1e3a8a;
      font-size: 1.8rem;
      font-weight: 600;
    }

    label {
      font-weight: 500;
      color: #1e3a8a;
      margin-bottom: 0.5rem;
      display: block;
    }

    input {
      width: 100%;
      padding: 0.8rem;
      margin-bottom: 1rem;
      border: none;
      border-radius: 0.5rem;
      background: rgba(255, 255, 255, 0.8);
      color: #333;
      font-size: 1rem;
    }

    input:focus {
      background: white;
      box-shadow: 0 0 8px rgba(37, 99, 235, 0.5);
      outline: none;
    }

    input::placeholder {
      color: #64748b;
    }

    button {
      width: 100%;
      padding: 0.8rem;
      background: linear-gradient(135deg, rgb(0, 0, 0) 0%, rgba(95, 109, 155, 0.4) 100%);
      color: white;
      border: none;
      border-radius: 0.5rem;
      font-weight: 600;
      cursor: pointer;
      box-shadow: 0 4px 6px rgba(37, 99, 235, 0.2);
    }

    button:hover {
      background: linear-gradient(135deg, rgb(69, 71, 77) 0%, #2563eb 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 12px rgba(37, 99, 235, 0.3);
    }

    button:active {
      transform: translateY(0);
    }

    .error-type {
      color: rgb(127, 0, 0);
      font-weight: 600;
      text-align: center;
      margin-bottom: 0.5rem;
    }


    .error {
      color: #dc2626;
      text-align: center;
      font-size: 0.65rem;

    }

    footer {
      background: linear-gradient(135deg, rgb(61, 61, 61) 0%, rgb(59, 59, 59) 100%);
      color: white;
      text-align: center;
      padding: 1.5rem;
      width: 100%;
      box-shadow: 0 -4px 6px rgba(0, 0, 0, 0.1);
    }

    footer p {
      font-size: 0.9rem;
      margin: 0.5rem 0;
    }

    @media (max-width: 768px) {
      header {
        padding: 1rem;
      }

      .logo h1 {
        font-size: 1.5rem;
      }

      .logo h3 {
        font-size: 1rem;
      }

      nav ul {
        flex-direction: column;
        gap: 0.5rem;
      }

      .login-container {
        width: 95%;
        padding: 1.5rem;
      }
    }

    a:focus,
    button:focus,
    input:focus {
      outline: 2px solid #3b82f6;
      outline-offset: 2px;
    }
  </style>
</head>

<body>
  <header>
    <div class="logo">
      <h1>YANET ሆስፒታል</h1>
      <img src="images/logo.jpg" height="120px" width="120px" alt="Yanet Hospital Logo">
      <h3>YANET Hospital</h3>
    </div>
    <nav>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="Medical-History.php">Medical-History</a></li>
        <li><a href="Regestteration.php">Register</a></li>
      </ul>
    </nav>
  </header>

  <div class="login-container">
    <h2>መግባት</h2>
    <h2>Login</h2>
    <form method="POST" action="login.php">
      <label for="username">Username (የተጠቃሚ ስም)</label>
      <input type="text" id="username" name="username" placeholder="Enter username" required>
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="Enter password" required>
      <button type="submit">Login (መግባት)</button>
      <?php if (isset($error)): ?>
        <p class="error-type"><?php echo htmlspecialchars($error_type); ?></p>
        <p class="error"><?php echo htmlspecialchars($error); ?> (ስህተት)</p>
      <?php endif; ?>
    </form>
  </div>

  <footer>
    <p>© 2025 Yanet@123. All rights reserved.</p>
    <p>Hawassa, Ethiopia</p>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>