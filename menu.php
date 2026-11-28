<?php
include 'db.php'; // connect to the db

// make the db return false on error (instead of stopping the page)
mysqli_report(MYSQLI_REPORT_OFF);


// get the link from the url (menu.php?link=olive-thyme)
$link = "";
if (isset($_GET['link'])) {
    $link = $_GET['link'];
}

// find the store that has this link
$stmt = $db->prepare("SELECT StoreID, StoreName FROM shops WHERE PageID = ?");
$stmt->bind_param("s", $link);
$stmt->execute();
$shop = $stmt->get_result()->fetch_assoc();


// if no store has this link, show a message and stop
if (!$shop) {
    echo '<p style="display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; font-size: 20px; font-weight: bold;">
    Menu not found.
    </p>';
    exit;
}



// get the categories of this store
$stmt = $db->prepare("SELECT CategoryID, CategoryName FROM categories WHERE StoreID = ? ORDER BY CategoryID ASC");
$stmt->bind_param("i", $shop['StoreID']);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); // returns data as an ASSOCIATIVE array
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($shop['StoreName']); ?> - Menu</title>

    <!-- stylesheet -->
    <link rel="stylesheet" href="css/menu.css" />

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
</head>

<body>
    <main class="menu-page">

        <!-- Store name -->
        <h1 class="store-name"><?php echo htmlspecialchars($shop['StoreName']); ?></h1>

        <?php if (count($categories) == 0) { ?>
            <p class="empty">This menu is empty for now.</p>
        <?php } ?>

        <!-- Categories and their items -->
        <?php foreach ($categories as $category) { ?>
            <?php
            // get the items of this category
            $stmt = $db->prepare("SELECT ItemName, Description, Price, ImageURL FROM menu_items WHERE CategoryID = ? ORDER BY ItemID ASC");
            $stmt->bind_param("i", $category['CategoryID']);
            $stmt->execute();
            $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            ?>

            <!-- skip categories that have no items -->
            <?php if (count($items) > 0) { ?>
                <section class="category">
                    <h2><?php echo htmlspecialchars($category['CategoryName']); ?></h2>

                    <?php foreach ($items as $item) { ?>
                        <div class="item">
                            <?php if ($item['ImageURL'] != "") { ?>
                                <img src="<?php echo htmlspecialchars($item['ImageURL']); ?>"
                                    alt="<?php echo htmlspecialchars($item['ItemName']); ?>" class="item-image" />
                            <?php } ?>
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['ItemName']); ?></h3>
                                <p><?php echo htmlspecialchars($item['Description']); ?></p>
                            </div>
                            <span class="item-price">$<?php echo number_format($item['Price'], 2); ?></span>
                        </div>
                    <?php } ?>
                </section>
            <?php } ?>
        <?php } ?>

    </main>
</body>

</html>