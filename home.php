<?php

include 'db.php'; //mnaamel connect aal db

$sql = "SELECT *
FROM shops
ORDER BY StoreID ASC
LIMIT 3;";
$result = mysqli_query($db, $sql) or die(mysqli_error($db));
$shops = mysqli_fetch_assoc($result); // returns data as an ASSOCIATIVE array
?>



<!doctype html>
<html lang="en">

<head>
    <!-- Page settings -->
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>QR2Menu</title>

    <!-- Main stylesheet -->
    <link rel="stylesheet" href="css/style.css" />

    <!--  Google Fonts: preconnect speeds up loading the font, then the DM Sans font is imported -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
</head>

<body>
    <!-- Header and navigation -->
    <header class="site-header">
        <nav class="navbar container">
            <!-- Website logo and name -->
            <a class="brand" href="#home">
                <img src="assets/logo.png" alt="logo" class="brand-logo" />
                <span>qr<span class="brand-two">2</span>menu</span>
            </a>

            <!-- Links to the main sections -->
            <div class="nav-links">
                <a class="nav-link active" href="#home">Home</a>
                <a class="nav-link" href="#menus">Menus</a>
                <a class="nav-link" href="#contact">Contact</a>
            </div>

            <!-- Sign-up button and mobile menu button -->
            <div class="nav-actions">
                <a class="nav-link" href="login.html">Log In</a>
                <a class="button button-small" href="signup.html">Sign Up</a>
                <button class="menu-toggle" type="button">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </nav>
    </header>

    <main>
        <!-- Hero section -->
        <section class="hero section" id="home">
            <div class="container hero-grid">
                <!-- Hero text and buttons -->
                <div class="hero-copy">
                    <h1>Your menu,<br /><span>one scan</span> away.</h1>

                    <p class="hero-description">
                        Create a digital menu, keep it up to date, and let your customers
                        explore your offerings with a simple QR code.
                    </p>

                    <!-- Hero buttons -->
                    <div class="hero-actions">
                        <a class="button" href="#">Get started</a>
                        <a class="text-button" href="#menus">
                            Explore restaurants <span>→</span>
                        </a>
                    </div>

                    <!-- Short message below the buttons -->
                    <div class="hero-note">
                        <div class="note-icon">✓</div>
                        <span>No printed menus. No hassle. Just scan and enjoy.</span>
                    </div>
                </div>

                <!-- Hero image and floating labels -->
                <div class="hero-visual">
                    <div class="visual-glow"></div>

                    <div class="floating-tag tag-top">
                        <span class="tag-check">✓</span> Menu updated!
                    </div>

                    <img src="assets/mock.png" alt="Digital restaurant menu" />

                    <div class="floating-tag tag-bottom">
                        <svg class="qr-mini" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                            <path
                                d="M3 3h8v8H3V3zm2 2v4h4V5H5zm8-2h8v8h-8V3zm2 2v4h4V5h-4zM3 13h8v8H3v-8zm2 2v4h4v-4H5zm13-2h3v2h-3v-2zm-3 0h2v3h-2v-3zm3 3h3v3h-3v-3zm-3 3h2v2h-2v-2zm3 2h3v-2h-3v2z" />
                        </svg>
                        Scan. Browse. Enjoy.
                    </div>
                </div>
            </div>
        </section>

        <hr />

        <!-- Popular restaurants section -->
        <section class="section restaurants-section" id="menus">
            <div class="container">
                <!-- Section title and desktop link -->
                <div class="section-heading">
                    <div>
                        <span class="eyebrow">A taste of what's out there</span>
                        <h2>Popular <span>restaurants</span></h2>
                    </div>

                    <a class="text-button desktop-link" href="#menus">
                        Explore all menus <span>→</span>
                    </a>
                </div>

                <!-- Restaurant cards grid fetched 3 shops -->
                <div class="restaurant-grid" id="restaurant-grid">
                    <?php foreach ($shops as $shop) { ?>
                        <div class="restaurant-card">
                            <img src="assets/restaurant.jpg" alt="Restaurant" />
                            <h3><?php echo $shop['StoreName']; ?></h3>
                        </div>
                    <?php } ?>
                </div>

                <!-- Link shown on mobile screens -->
                <a class="text-button mobile-link" href="#menus">
                    Explore all menus <span>→</span>
                </a>
            </div>
        </section>

        <!-- Sign-up call-to-action section -->
        <section class="cta-band" id="signup">
            <div class="container cta-content">
                <!-- Call-to-action text -->
                <div>
                    <span class="eyebrow eyebrow-light">Ready to go digital?</span>
                    <h2>Make your menu<br />work smarter.</h2>
                </div>

                <a class="button button-light" href="#contact">Let's get started</a>

                <!-- Decorative background circle -->
                <div class="cta-orbit"></div>
            </div>
        </section>

        <!-- Contact section -->
        <section class="section contact-section" id="contact">
            <div class="container contact-grid">
                <!-- Contact information -->
                <div class="contact-copy">
                    <span class="eyebrow">We're here to help</span>
                    <h2>Let's talk<br /><span>menus.</span></h2>
                    <p>
                        Have a question or want to bring your business to QR2Menu? Send us
                        a message and let's make it happen.
                    </p>

                    <div class="contact-detail">
                        <span class="detail-icon">✉</span>
                        <span>We'd love to hear from you.</span>
                    </div>
                </div>

                <!-- Contact form (currently a preview) -->
                <form class="contact-form" id="contact-form">
                    <!-- Name and email fields -->
                    <div class="form-row">
                        <label>
                            Full name
                            <input type="text" name="name" placeholder="Your name" required />
                        </label>

                        <label>
                            Email address
                            <input type="email" name="email" placeholder="you@example.com" required />
                        </label>
                    </div>

                    <!-- Subject field -->
                    <label>
                        Subject
                        <input type="text" name="subject" placeholder="How can we help?" required />
                    </label>

                    <!-- Message field -->
                    <label>
                        Message
                        <textarea name="message" rows="5" placeholder="Write your message..." required></textarea>
                    </label>

                    <button class="button form-submit" type="submit">
                        Send message
                    </button>

                    <!-- JavaScript can update this notice -->
                    <p class="form-notice" id="form-notice">
                        This contact form is a preview and is not connected yet.
                    </p>
                </form>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <?php include("includes/footer.php"); ?>


    <script src="script.js"></script>
</body>

</html>