<?php
require 'db.php';

$sql = 'SELECT StoreName, PageID FROM shops ORDER BY StoreID ASC';
$shops = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Stores - QR2Menu</title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
</head>

<body class="stores-page">
    <header class="site-header">
        <nav class="navbar container">
            <a class="brand" href="home.php">
                <img src="assets/logo.png" alt="" class="brand-logo" />
                <span>qr<span class="brand-two">2</span>menu</span>
            </a>

            <div class="nav-links" id="main-navigation">
                <a class="nav-link" href="home.php">Home</a>
                <a class="nav-link compact-login" href="login.html">Log In</a>
            </div>

            <div class="nav-actions">
                <a class="nav-link" href="login.html">Log In</a>
                <a class="button button-small" href="signup.html">Sign Up</a>
                <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false"
                    aria-controls="main-navigation">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </nav>
    </header>

    <main class="container">
        <div class="section-heading">
            <div>
                <h1>All <span>restaurants</span></h1>
            </div>

            <input class="store-search" type="text" placeholder="Search stores" aria-label="Search stores" />
        </div>

        <?php include 'includes/restaurant-grid.php'; ?>
    </main>

    <script src="script.js"></script>
</body>

</html>