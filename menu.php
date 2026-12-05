<?php
require 'db.php';
require 'includes/items-images.php';

// Let each query report its own result.
mysqli_report(MYSQLI_REPORT_OFF);

// Read the menu link from the URL.
$link = (string) filter_input(INPUT_GET, 'link');

// Find the store associated with this link.
$stmt = $conn->prepare('SELECT StoreID, StoreName FROM shops WHERE PageID = ?');
$stmt->bind_param('s', $link);
$stmt->execute();
$shop = $stmt->get_result()->fetch_assoc();

// Stop if the link does not match a store.
if (!$shop) {
    http_response_code(404);
    echo '<!doctype html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Menu not found</title>
        <link rel="stylesheet" href="css/menu.css">
    </head>
    <body>
        <main class="menu-page">
            <p class="empty">Menu not found.</p>
        </main>
    </body>
    </html>';
    exit;
}

// Load the store's categories.
$stmt = $conn->prepare('SELECT CategoryID, CategoryName FROM categories WHERE StoreID = ? ORDER BY CategoryID ASC');
$stmt->bind_param('i', $shop['StoreID']);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($shop['StoreName'], ENT_QUOTES, 'UTF-8'); ?> - Menu</title>

    <!-- Page stylesheet. -->
    <link rel="stylesheet" href="css/menu.css" />

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
</head>

<body>
    <main class="menu-page">

        <h1 class="store-name"><?php echo htmlspecialchars($shop['StoreName'], ENT_QUOTES, 'UTF-8'); ?></h1>

        <!-- Show each category and its menu items. -->
        <?php $has_items = false; ?>
        <?php foreach ($categories as $category) { ?>
            <?php
            $stmt = $conn->prepare('SELECT ItemName, Description, Price, ImageURL FROM menu_items WHERE CategoryID = ? ORDER BY ItemID ASC');
            $stmt->bind_param('i', $category['CategoryID']);
            $stmt->execute();
            $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            ?>

            <?php if (count($items) > 0) { ?>
                <?php $has_items = true; ?>
                <section class="category">
                    <h2><?php echo htmlspecialchars($category['CategoryName'], ENT_QUOTES, 'UTF-8'); ?></h2>

                    <?php foreach ($items as $item) { ?>
                        <?php $imageUrl = menuImageUrl($item['ImageURL']); ?>
                        <div class="item">
                            <?php if ($imageUrl !== null) { ?>
                                <img src="<?php echo htmlspecialchars($imageUrl); ?>"
                                    alt="<?php echo htmlspecialchars($item['ItemName']); ?>" class="item-image" />
                            <?php } ?>
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['ItemName']); ?></h3>
                                <p><?= htmlspecialchars($item['Description'] ?? '') ?></p>
                            </div>
                            <span class="item-price">$<?php echo number_format($item['Price'], 2); ?></span>
                        </div>
                    <?php } ?>
                </section>
            <?php } ?>
        <?php } ?>

        <?php if (!$has_items): ?>
            <p class="empty">This menu is empty for now.</p>
        <?php endif; ?>

    </main>
</body>

</html>