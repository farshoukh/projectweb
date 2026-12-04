<?php
session_start();

if (!isset($_SESSION['loggedin'], $_SESSION['user_id']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.html');
    exit;
}

require 'db.php';

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT UserID FROM users WHERE UserID = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    header('Location: logout.php');
    exit;
}

// Load the signed-in user's stores.
$stmt = $conn->prepare('SELECT StoreID, StoreName FROM shops WHERE OwnerID = ? ORDER BY StoreID ASC LIMIT 3');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$shops = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Use the first store by default, or select one of the user's other stores.
$store_id = (int) ($shops[0]['StoreID'] ?? 0);
$wanted = filter_input(INPUT_GET, 'store', FILTER_VALIDATE_INT);
foreach ($shops as $shop) {
    if ((int) $shop['StoreID'] === $wanted) {
        $store_id = $wanted;
    }
}

$stmt = $conn->prepare('SELECT CategoryID, CategoryName FROM categories WHERE StoreID = ? ORDER BY CategoryID ASC');
$stmt->bind_param('i', $store_id);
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

    <!-- Load the page font. -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
</head>

<body>
    <!-- Main navigation. -->
    <header class="site-header">
        <nav class="navbar container">
            <!-- Website logo and name -->
            <a class="brand" href="home.php">
                <img src="assets/logo.png" alt="logo" class="brand-logo" />
                <span>qr<span class="brand-two">2</span>menu</span>
            </a>

            <div class="nav-links">
                <a class="nav-link active" href="home.php">Home</a>
                <a class="nav-link" href="dashboard.php">Stores</a>
            </div>
            <!-- Sign out. -->
            <div class="nav-actions">
                <a class="button button-small" href="logout.php">Log out</a>
            </div>
        </nav>
    </header>

    <main class="dashboard">
        <section class="items-section">
            <div class="items-top">
                <h1>Menu items</h1>
                <?php if ($store_id): ?>
                    <form class="item-search">
                        <label for="item-search">Search items</label>
                        <input type="search" id="item-search" name="q" maxlength="150" disabled>
                        <button type="button" class="button button-small" disabled>Search</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="store-selector">
                <?php foreach ($shops as $shop): ?>
                    <a class="store-link <?= $shop['StoreID'] == $store_id ? 'active' : '' ?>"
                        href="items.php?store=<?= $shop['StoreID'] ?>">
                        <?= htmlspecialchars($shop['StoreName']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (!$store_id): ?>
                <p>You don't have any stores yet.</p>
            <?php else: ?>
                <form class="add-category-form">
                    <label>New category <input type="text" name="category_name" maxlength="100" disabled></label>
                    <button type="button" class="button button-small" disabled>Add category</button>
                </form>
                <?php if ($categories === []): ?>
                    <p>This store has no categories yet.</p>
                <?php endif; ?>
            <?php endif; ?>

            <div class="categories">
                <?php foreach ($categories as $category): ?>
                    <?php
                    $sql = 'SELECT ItemName, Description, Price, ImageURL FROM menu_items
                            WHERE CategoryID = ? ORDER BY ItemID ASC';
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param('i', $category['CategoryID']);
                    $stmt->execute();
                    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    ?>

                    <section class="category-card">
                        <div class="category-header">
                            <h2><?= htmlspecialchars($category['CategoryName']) ?></h2>
                        </div>

                        <details class="category-edit">
                            <summary>Edit category</summary>
                            <form class="add-item-form">
                                <label>Category name <input type="text" name="category_name" maxlength="100" disabled
                                        value="<?= htmlspecialchars($category['CategoryName']) ?>"></label>
                                <button type="button" class="button button-small" disabled>Save</button>
                                <button type="button" class="button button-small button-delete" disabled>Delete</button>
                            </form>
                        </details>

                        <?php foreach ($items as $item): ?>
                            <div class="item">
                                <?php if (!empty($item['ImageURL'])): ?>
                                    <img src="<?= htmlspecialchars($item['ImageURL']) ?>"
                                        alt="<?= htmlspecialchars($item['ItemName']) ?>" class="item-image">
                                <?php endif; ?>
                                <div class="item-info">
                                    <h3><?= htmlspecialchars($item['ItemName']) ?></h3>
                                    <p><?= htmlspecialchars($item['Description'] ?? '') ?></p>
                                </div>
                                <span class="item-price">$<?= $item['Price'] ?></span>
                                <details class="item-edit">
                                    <summary>Edit item</summary>
                                    <form class="add-item-form">
                                        <label>Item name <input type="text" name="item_name" maxlength="150" disabled
                                                value="<?= htmlspecialchars($item['ItemName']) ?>"></label>
                                        <label>Price <input type="number" name="price" min="0" max="99999999.99"
                                                step="0.01" disabled value="<?= $item['Price'] ?>"></label>
                                        <label>Description <input type="text" name="description" maxlength="1000" disabled
                                                value="<?= htmlspecialchars($item['Description'] ?? '') ?>"></label>
                                        <button type="button" class="button button-small" disabled>Save</button>
                                        <button type="button" class="button button-small button-delete" disabled>Delete</button>
                                    </form>
                                </details>
                            </div>
                        <?php endforeach; ?>

                        <form class="add-item-form">
                            <label>Item name <input type="text" name="item_name" maxlength="150" disabled></label>
                            <label>Price <input type="number" name="price" min="0" max="99999999.99" step="0.01" disabled></label>
                            <label>Description <input type="text" name="description" maxlength="1000" disabled></label>
                            <button type="button" class="button button-small" disabled>Add item</button>
                        </form>
                    </section>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</body>

</html>
