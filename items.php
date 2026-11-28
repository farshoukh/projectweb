<?php
session_start();
include 'db.php'; // connect to the db

// make the db return false on error (instead of stopping the page)
mysqli_report(MYSQLI_REPORT_OFF);

// if the user is not logged in, redirect to the login page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['email'];

// get the user's ID from the email
$stmt = $db->prepare("SELECT UserID FROM users WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$user_id = $user['UserID'];

// select the first 3 stores of the user
$stmt = $db->prepare("SELECT StoreID, StoreName, PageID FROM shops WHERE OwnerID = ? ORDER BY StoreID ASC LIMIT 3");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$shops = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// choose which store to show: the one in the url (?store=2), otherwise the first one
$store_id = 0;
if (count($shops) > 0) {
    $store_id = $shops[0]['StoreID'];
}
if (isset($_GET['store'])) {
    $wanted = (int) $_GET['store'];
    // only accept it if it is one of the user's stores
    foreach ($shops as $shop) {
        if ($shop['StoreID'] == $wanted) {
            $store_id = $wanted;
        }
    }
}

// get the categories of this store
$stmt = $db->prepare("SELECT CategoryID, CategoryName FROM categories WHERE StoreID = ? ORDER BY CategoryID ASC");
$stmt->bind_param("i", $store_id);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Items</title>

    <!-- stylesheet -->
    <link rel="stylesheet" href="css/dashboard.css" />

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
            <a class="brand" href="home.php">
                <img src="assets/logo.png" alt="logo" class="brand-logo" />
                <span>qr<span class="brand-two">2</span>menu</span>
            </a>

            <div class="nav-links">
                <a class="nav-link active" href="home.php">Home</a>
                <a class="nav-link" href="dashboard.php">Qr</a>
            </div>
            <!-- Log out button -->
            <div class="nav-actions">
                <a class="button button-small" href="login.html">Log out</a>
            </div>
        </nav>
    </header>

    <!-- Dashboard content -->
    <main class="dashboard">
        <!-- Items management section -->
        <section id="items" class="items-section">
            <div class="items-top">
                <h2>Menu items</h2>
                <input type="text" placeholder="Search items" />
            </div>

            <!-- Choose a store -->
            <div class="store-selector">
                <?php foreach ($shops as $shop) { ?>
                    <a class="store-link <?php if ($shop['StoreID'] == $store_id) {
                        echo 'active';
                    } ?>"
                        href="?store=<?php echo $shop['StoreID']; ?>">
                        <?php echo htmlspecialchars($shop['StoreName']); ?>
                    </a>
                <?php } ?>
            </div>

            <?php if (count($shops) == 0) { ?>
                <p>You don't have any stores yet.</p>
            <?php } ?>

            <!-- Add a new category -->
            <form class="add-category-form">
                <input type="text" placeholder="New category name" />
                <button type="submit" class="button button-small">
                    Add category
                </button>
            </form>

            <!-- Categories and their items -->
            <div class="categories">

                <?php foreach ($categories as $category) { ?>
                    <?php
                    // get the items of this category
                    $stmt = $db->prepare("SELECT ItemID, ItemName, Description, Price, ImageURL FROM menu_items WHERE CategoryID = ? ORDER BY ItemID ASC");
                    $stmt->bind_param("i", $category['CategoryID']);
                    $stmt->execute();
                    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    ?>

                    <div class="category-card">
                        <div class="category-header">
                            <h3><?php echo htmlspecialchars($category['CategoryName']); ?></h3>
                            <div class="icon-buttons">
                                <!-- Edit category -->
                                <button type="button" class="icon-button">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2">
                                        <path d="M12 20h9"></path>
                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                    </svg>
                                </button>
                                <!-- Delete category -->
                                <button type="button" class="icon-button delete-button">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6l-1 14H6L5 6"></path>
                                        <path d="M10 11v6M14 11v6"></path>
                                        <path d="M9 6V4h6v2"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <?php foreach ($items as $item) { ?>
                            <div class="item">
                                <?php if ($item['ImageURL'] != "") { ?>
                                    <img src="<?php echo htmlspecialchars($item['ImageURL']); ?>"
                                        alt="<?php echo htmlspecialchars($item['ItemName']); ?>" class="item-image" />
                                <?php } ?>
                                <div class="item-info">
                                    <h4><?php echo htmlspecialchars($item['ItemName']); ?></h4>
                                    <p><?php echo htmlspecialchars($item['Description']); ?></p>
                                </div>
                                <span class="item-price">$<?php echo $item['Price']; ?></span>
                                <div class="icon-buttons">
                                    <!-- Edit item -->
                                    <button type="button" class="icon-button">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                    </button>
                                    <!-- Delete item -->
                                    <button type="button" class="icon-button delete-button">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6l-1 14H6L5 6"></path>
                                            <path d="M10 11v6M14 11v6"></path>
                                            <path d="M9 6V4h6v2"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        <?php } ?>

                        <!-- Add an item to this category -->
                        <form class="add-item-form">
                            <input type="text" placeholder="Item name" />
                            <input type="number" placeholder="Price" />
                            <input type="text" placeholder="Description" />
                            <input type="file" />
                            <button type="submit" class="button button-small">
                                Add item
                            </button>
                        </form>
                    </div>
                <?php } ?>

            </div>
        </section>
    </main>
</body>

</html>