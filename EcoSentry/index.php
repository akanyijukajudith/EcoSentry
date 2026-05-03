<?php
include 'db.php';

$categoriesQuery = 'SELECT id, name FROM categories ORDER BY name';
$categoriesResult = $conn->query($categoriesQuery);
$categories = [];
while ($row = $categoriesResult->fetch_assoc()) {
    $categories[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>EcoSentry - Smart Disposal For Cleaner World</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <a href="https://wa.me/256705997176" class="whatsapp-float" target="_blank">
        <i class="fab fa-whatsapp"></i>
    </a>

    <header>
        <div class="logo">EcoSentry</div>
        <nav>
            <a href="index.php">Home</a>
            <a href="about.html">About</a>
            <a href="services.html">Services</a>
            <a href="contact.html">Contact</a>
            <a href="admin-login.php">Admin</a>
        </nav>
    </header>

    <section class="hero">
        <div class="hero-slideshow">
            <div class="hero-slide active"></div>
            <div class="hero-slide"></div>
        </div>
        <div class="hero-text">
            <h1>Smart Disposal For Cleaner World</h1>
            <p>Helping homes and businesses manage waste through pickup, sorting, recycling, and consulting services.</p>
            <a href="#appointment" class="btn">Schedule Pickup</a>
        </div>
    </section>

    <section id="appointment" class="appointment-section">
        <div class="form-box">
            <h2>Get An Appointment</h2>

            <form id="pickupForm" action="submit.php" method="post">
                <input type="text" id="full_name" name="full_name" placeholder="Full Name" required />
                <input type="email" id="email" name="email" placeholder="Email" required />
                <input type="text" id="phone" name="phone" placeholder="Phone Number" required />
                <input type="text" id="location" name="location" placeholder="Location / Address" required />

                <select id="category" name="category" required>
                    <option value="">Select Waste Type</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>

                <input type="date" id="pickup_date" name="pickup_date" required />
                <textarea id="message" name="message" placeholder="Message"></textarea>

                <button type="submit" class="btn">Send Request</button>
            </form>
        </div>
    </section>

    <section class="process">
        <h2>A Simple Process For All Your Waste Management Needs</h2>
        <div class="cards">
            <div class="card">
                <img src="images/Pickup.jpg" alt="">
                <h3>Request & Pickup</h3>
                <p>Customers submit pickup requests online.</p>
            </div>
            <div class="card">
                <h3>Transportation</h3>
                <img src="images/Pickup2.jpg" alt="">
                <p>Collected waste is transported safely.</p>
            </div>
            <div class="card">
                <h3>Sorting & Processing</h3>
                <img src="images/Recyclin 2.jpg" alt="">
                <p>Waste is separated into reusable categories.</p>
            </div>
            <div class="card">
                <h3>Disposal & Recycling</h3>
                <img src="images/Recycling.jpg" alt="">
                <p>Waste is properly disposed or recycled.</p>
            </div>
        </div>
    </section>

    <section class="services-preview">
        <h2>Waste Solutions For Brighter Tomorrow</h2>
        <p>We provide reliable waste collection, recycling, and environmental support for healthier communities.</p>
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
    </footer>

    <script src="script.js"></script>
</body>

</html>