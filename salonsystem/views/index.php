<?php
// index.php

require_once __DIR__ . '/../config/database.php'; // adjust path if needed

function getServices($pdo, $category) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE category = :category ORDER BY service_id ASC");
    $stmt->execute(['category' => $category]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$hairServices = getServices($pdo, 'hair');
$skinServices = getServices($pdo, 'skin');
$nailServices = getServices($pdo, 'nails'); // Correct category name
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vika de Luxe | Salon System</title>
    <link href="https://fonts.googleapis.com/css?family=Quicksand:400,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/salonsystem/assets/css/index.css">
    <style>html { scroll-behavior: smooth; }</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">
        <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
        <h1 class="name">Vika de Luxe</h1>
    </div>
    <div class="navbar-links">
        <a href="#home">Home</a>
        <a href="#about-us">About Us</a>
        <a href="#services">Services</a>
        <a href="#contact-us">Contact</a>
        <a href="#gallery">Gallery</a>
        <a href="/salonsystem/views/login.php" class="book-now">Book Now</a>
    </div>
</nav>

<div id="home" class="home">
    <img src="/salonsystem/assets/img/background-picture-home.jpg" alt="bg-home" class="bg-home">
    <p class="home-des">
        <span class="welcome">Welcome to</span><br>
        <span class="highlight">Vika de Luxe</span><br>
        destination for expert hair, nail, and skin care. Experience beauty, confidence, and relaxation all in one place.
    </p>
</div>

<div id="gallery" class="gallery">
    <h1 class="gallery-title">View Our Works</h1>
    <div class="gallery-images">
        <img src="/salonsystem/assets/img/image-1.jpg" alt="image-1">
        <img src="/salonsystem/assets/img/image-2.jpg" alt="image-2"> 
        <img src="/salonsystem/assets/img/image-3.jpg" alt="image-3"> 
        <img src="/salonsystem/assets/img/image-4.jpg" alt="image-4"> 
        <img src="/salonsystem/assets/img/image-5.jpg" alt="image-5"> 
        <img src="/salonsystem/assets/img/image-6.jpg" alt="image-6"> 
        <img src="/salonsystem/assets/img/image-7.jpg" alt="image-7"> 
        <img src="/salonsystem/assets/img/image-8.jpg" alt="image-8"> 
        <img src="/salonsystem/assets/img/image-9.jpg" alt="image-9"> 
        <img src="/salonsystem/assets/img/image-10.jpg" alt="image-10"> 
    </div>
</div>

<div id="about-us">
    <div class="about-us-wrapper">
        <div class="about-us-bg">
            <img src="/salonsystem/assets/img/side-2.jpg" alt="side-2">
        </div>
        <div class="about-us-container">
            <div class="about-us">
                <h1 class="about-title">About Us</h1>
                <p class="about-des">
                    At Vika de Luxe, we are dedicated to providing exceptional beauty services that enhance your natural beauty and boost your confidence. Our team of skilled professionals specializes in hair styling, nail care, and skin treatments, using only the highest quality products to ensure you receive the best care possible. We believe that beauty is more than just appearance; it's about how you feel inside. That's why we strive to create a welcoming and relaxing environment where you can unwind and indulge in self-care. Whether you're looking for a fresh haircut, a rejuvenating facial, or a glamorous manicure, Vika de Luxe is your go-to destination for all things beauty. Experience the difference with us and let us help you look and feel your absolute best.
                </p>
            </div>
        </div>
    </div>

    <div class="why-choose-us-wrapper">
        <div class="why-choose-us-bg">
            <img src="/salonsystem/assets/img/side-1.jpg" alt="side-1">
        </div>
        <div class="why-choose-us-container">
            <div class="why-choose-us"> 
                <h1 class="why-title">Why Our Clients Choose Us</h1>
                <p class="why-des">
                    We deliver expert hair, nail, and skin care services with personalized attention, a welcoming atmosphere, and exceptional quality, leaving every client confident and refreshed.
                </p>
            </div>
        </div>
    </div>
</div>

<div id="services" class="services-container">
    <h1 class="services-title">Our Services</h1>

    <div class="service-card-wrapper">
        <img src="/salonsystem/assets/img/bg-services.jpg" alt="bg-services" class="bg-services">
        <div class="hair-care-card">
            <h1 class="hair-care-title">Hair Care</h1>
            <p class="hair-care-des">Experience expert hair care services including haircuts, coloring, and styling.</p>
            <table class="hair-care-table">
                <thead>
                    <tr>
                        <th>Service Name</th>
                        <th>Duration</th>
                        <th>Price (₱)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($hairServices as $service): ?>
                        <tr>
                            <td><?= htmlspecialchars($service['service_name']); ?></td>
                            <td><?= htmlspecialchars($service['duration_minutes']); ?> mins</td>
                            <td><?= htmlspecialchars($service['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="service-card-wrapper">
        <img src="/salonsystem/assets/img/bg-services.jpg" alt="bg-services" class="bg-services">
        <div class="nail-care-card">
            <h1 class="nail-care-title">Nail Care</h1>
            <p class="nail-care-des">Indulge in luxurious nail care services including manicures, pedicures, and nail art.</p>
            <table class="nail-care-table">
                <thead>
                    <tr>
                        <th>Service Name</th>
                        <th>Duration</th>
                        <th>Price (₱)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($nailServices as $service): ?>
                        <tr>
                            <td><?= htmlspecialchars($service['service_name']); ?></td>
                            <td><?= htmlspecialchars($service['duration_minutes']); ?> mins</td>
                            <td><?= htmlspecialchars($service['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="service-card-wrapper">
        <img src="/salonsystem/assets/img/bg-services.jpg" alt="bg-services" class="bg-services">
        <div class="skin-care-card">
            <h1 class="skin-care-title">Skin Care</h1>
            <p class="skin-care-des">Pamper yourself with our premium skin care treatments, including facials, waxing, and professional make-up.</p>
            <table class="skin-care-table">
                <thead>
                    <tr>
                        <th>Service Name</th>
                        <th>Duration</th>
                        <th>Price (₱)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($skinServices as $service): ?>
                        <tr>
                            <td><?= htmlspecialchars($service['service_name']); ?></td>
                            <td><?= htmlspecialchars($service['duration_minutes']); ?> mins</td>
                            <td><?= htmlspecialchars($service['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table> 
        </div>
    </div>
</div>

<div id="contact-us" class="contact-us-container">
    <img src="/salonsystem/assets/img/contact-bg.jpg" alt="bg-contact-us" class="bg-contact-us">
    <h1 class="contact-us-title">Contact Us</h1>
    <p class="contact-us-des">Have questions or want to reach out to us?</p>
    <div class="contact-us-form">
        <form action="">
            <input type="text" placeholder="Your First Name" required><br>
            <input type="text" placeholder="Your Last Name" required><br>
            <input type="email" placeholder="Your Email" required><br>
            <textarea placeholder="Your Message" required></textarea><br>
            <button type="submit">Send Message</button>
        </form>
    </div>
    <div class="socials">
        <p class="socials-des">Follow us on</p>
        <a href="#"><img src="/salonsystem/assets/img/facebook-icon.png" alt="facebook-icon"></a>
        <a href="#"><img src="/salonsystem/assets/img/instagram-icon.jpg" alt="instagram-icon"></a>
        <a href="#"><img src="/salonsystem/assets/img/email-icon.png" alt="email-icon"></a>
    </div>
</div>

</body>
</html>
