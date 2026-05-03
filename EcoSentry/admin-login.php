<?php
include 'db.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $conn->prepare('SELECT password_hash FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->bind_result($passwordHash);
    if ($stmt->fetch() && $passwordHash === hash('sha256', $password)) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        header('Location: admin.php');
        exit;
    }

    $message = 'Invalid admin login. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Login - EcoSentry</title>
    <link rel="stylesheet" href="style.css" />
</head>

<body>
    <header>
        <div class="logo">EcoSentry</div>
        <nav>
            <a href="index.php">Home</a>
            <a href="admin.php">Admin</a>
        </nav>
    </header>

    <section class="page-banner">
        <h1>Admin Login</h1>
        <p>Secure access to the booking management panel.</p>
    </section>

    <section class="appointment-section">
        <div class="form-box admin-box">
            <h2>Administrator Access</h2>
            <?php if ($message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <form method="post" action="admin-login.php">
                <input type="text" name="username" placeholder="Username" required />
                <input type="password" name="password" placeholder="Password" required />
                <button type="submit" class="btn">Sign In</button>
            </form>
            <p style="margin-top: 14px; font-size: 14px; color: #555;">Use <strong>admin</strong> / <strong>Admin@123</strong></p>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-box">
                <h2>EcoSentry</h2>
                <p>Smart waste solutions for cleaner communities and a better environment.</p>
            </div>
            <div class="footer-box">
                <h3>Quick Links</h3>
                <a href="index.php">Home</a>
                <a href="about.html">About</a>
                <a href="services.html">Services</a>
                <a href="contact.html">Contact</a>
                <a href="admin.php">Admin</a>
            </div>
            <div class="footer-box">
                <h3>Contact</h3>
                <p>Email: support@ecosentry.com</p>
                <p>Phone: +256 705997176</p>
                <p>Kampala, Uganda.</p>
            </div>
            <div class="socials">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-whatsapp"></i></a>
            </div>
            <p class="footer-bottom">&copy; 2026 EcoSentry. All rights reserved.</p>
        </div>
    </footer>
</body>

</html>