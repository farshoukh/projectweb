<?php
session_start();

//mn3ml connect lal database
require 'db.php';

// Let each query report its own result instead of throwing a MySQLi exception.
mysqli_report(MYSQLI_REPORT_OFF);

// mnshuf eza el user 3amel login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // eza la , 7awlo 3al login page
    header('Location: login.html');
    exit;
}
// mnjeeb el user email mnl session variables
$email = $_SESSION['email'];
$error = '';

// Find the signed-in user's ID mn l email te3o
$stmt = $conn->prepare('SELECT UserID FROM users WHERE Email = ?'); // prepare statements to prevent SQL injection and lets us bind parameters '?' to the query
$stmt->bind_param('s', $email); //attaches $email mahal ? bl query 's' -> string
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$user_id = $user['UserID'];

// Load the user's stores, up to the three-store limit.
$stmt = $conn->prepare('SELECT StoreID, StoreName, PageID FROM shops WHERE OwnerID = ? ORDER BY StoreID ASC LIMIT 3');
$stmt->bind_param('i', $user_id); //attaches $user_id mahal ? bl query 'i' -> integer
$stmt->execute();
$shops = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle store creation, editing, and deletion. -WEEK 3-
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $store_id = $_POST['store_id'];

    if ($action === 'delete') {
        // The owner check prevents deleting another user's store.
        $stmt = $conn->prepare('DELETE FROM shops WHERE StoreID = ? AND OwnerID = ?');
        $stmt->bind_param('ii', $store_id, $user_id);  //attaches $store_id, $user_id mahal ? bl query 'ii' -> integer
        $stmt->execute();

        header('Location: dashboard.php');
        exit;
    }

    $name = trim($_POST['shop_name']);
    $slug = strtolower(trim($_POST['menu_link']));

    // Menu links can contain lowercase letters, numbers, and dashes.
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
        $error = 'Menu link can only have letters, numbers and dashes.';
    } elseif ($store_id === 'new' && count($shops) >= 3) {
        $error = 'You can only have 3 stores.';
    } else {
        // Ignore the current store when checking whether its link is available.
        $check_id = ($store_id === 'new') ? 0 : $store_id;
        $stmt = $conn->prepare('SELECT StoreID FROM shops WHERE PageID = ? AND StoreID != ?');
        $stmt->bind_param('si', $slug, $check_id); //attaches $slug, $check_id mahal ? bl query 's' -> string, 'i' -> integer
        $stmt->execute();
        $taken = $stmt->get_result()->fetch_assoc();

        if ($taken) {
            $error = 'This menu link is already taken, try another one.';
        } elseif ($store_id === 'new') {
            $stmt = $conn->prepare('INSERT INTO shops (StoreName, PageID, OwnerID) VALUES (?, ?, ?)');
            $stmt->bind_param('ssi', $name, $slug, $user_id); //attaches $name, $slug, $user_id mahal ? bl query 'ssi' -> string, string, integer

            if ($stmt->execute()) {
                header('Location: dashboard.php?store_id=' . $conn->insert_id . '&saved=1');
                exit;
            } else {
                $error = 'Could not create the store: ' . $conn->error;
            }
        } else {
            $stmt = $conn->prepare('UPDATE shops SET StoreName = ?, PageID = ? WHERE StoreID = ? AND OwnerID = ?');
            $stmt->bind_param('ssii', $name, $slug, $store_id, $user_id); //attaches $name, $slug, $store_id, $user_id mahal ? bl query

            if ($stmt->execute()) {
                header('Location: dashboard.php?store_id=' . $store_id . '&saved=1');
                exit;
            } else {
                $error = 'Could not save the store: ' . $conn->error;
            }
        }
    }
}

// Select the first store by default.
$selected = $shops[0] ?? null;

$wanted = $_GET['store_id'] ?? '';
if ($error !== '') {
    $wanted = $_POST['store_id'];
}

// A user can select only one of their own stores.
if ($wanted === 'new' && count($shops) < 3) {
    $selected = null;
} elseif ($wanted !== '') {
    foreach ($shops as $shop) {
        if ($shop['StoreID'] == $wanted) {
            $selected = $shop;
        }
    }
}

$shop_name = $selected['StoreName'] ?? '';
$menu_link = $selected['PageID'] ?? '';

if ($error !== '') {
    $shop_name = $_POST['shop_name'];
    $menu_link = $_POST['menu_link'];
}

if ($selected) {
    $_SESSION['store_id'] = $selected['StoreID'];
}

$menu_url = 'https://localhost/webproject/menu.php?link=' . $menu_link;
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($menu_url) . '&download=1';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage QR</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <!--  Google Fonts: preconnect speeds up loading the font, then the DM Sans font is imported -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
</head>

<body>

    <!-- Header -->
    <header class="site-header">
        <nav class="navbar container">

            <a class="brand" href="home.php">
                <img src="assets/logo.png" alt="logo" class="brand-logo">
                <span>qr<span class="brand-two">2</span>menu</span>
            </a>

            <div class="nav-links">
                <a class="nav-link active" href="home.php">Home</a>
                <a class="nav-link" href="items.php">Items</a>
            </div>

            <div class="nav-actions">
                <a class="button button-small" href="logout.php">Log out</a>
            </div>
        </nav>
    </header>

    <main class="dashboard">
        <section class="qr-section">

            <div class="qr-form">
                <h2>Manage your QR code</h2>

                <?php if ($error !== ''): ?>
                    <p style="color: red;"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <?php if (isset($_GET['saved'])): ?>
                    <p style="color: green;">Store saved.</p>
                <?php endif; ?>

                <!-- Changing the selection reloads the page with the chosen store. -->
                <form method="get" action="dashboard.php">
                    <label for="store-select">Choose a store</label>
                    <select id="store-select" name="store_id" onchange="this.form.submit()">
                        <?php foreach ($shops as $shop): ?>
                            <option value="<?= $shop['StoreID'] ?>" <?= ($selected && $shop['StoreID'] == $selected['StoreID']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($shop['StoreName']) ?>
                            </option>
                        <?php endforeach; ?>

                        <?php if (!$selected): ?>
                            <option value="new" selected>New store</option>
                        <?php endif; ?>
                    </select>
                </form>

                <?php if (count($shops) < 3): ?>
                    <a class="button button-small new-store" href="dashboard.php?store_id=new">+ New store</a>
                <?php else: ?>
                    <p class="store-limit">You have 3 stores. Delete one to create a new one.</p>
                <?php endif; ?>

                <!-- Create / Edit / Delete form -->
                <form method="post" action="dashboard.php">

                    <input type="hidden" name="store_id" value="<?= $selected ? $selected['StoreID'] : 'new' ?>">

                    <label for="shop-name">Store name</label>
                    <input type="text" id="shop-name" name="shop_name" placeholder="Enter your store name"
                        value="<?= htmlspecialchars($shop_name) ?>" required>

                    <label for="menu-link">Menu link</label>
                    <div class="link-row">
                        <span class="link-prefix">localhost/webpr/menu.php?link=</span>
                        <input type="text" id="menu-link" name="menu_link" placeholder="your-menu"
                            value="<?= htmlspecialchars($menu_link) ?>" required>
                    </div>

                    <button type="submit" name="action" value="save" class="button button-small">Save</button>

                    <?php if ($selected): ?>
                        <button type="submit" name="action" value="delete" class="button button-small button-delete"
                            onclick="return confirm('Delete this store?')">
                            Delete</button>
                    <?php endif; ?>
                </form>
            </div>

            <?php if ($selected): ?>
                <div class="qr-preview">
                    <img src="<?= $qr_url ?>" alt="Menu QR code" class="qr-image">
                    <a class="button button-small" href="<?php echo htmlspecialchars($qr_url); ?>">Download</a>
                    <a class="button button-small" href="<?= $menu_url ?>" target="_blank">Visit</a>
                </div>
            <?php endif; ?>

        </section>
    </main>
</body>

</html>