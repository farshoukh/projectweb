<?php
session_start();
include 'db.php'; // mnaamel connect aal db

// khalli el db yraje3 false eza fi error (badal ma ynz3 el safha)
mysqli_report(MYSQLI_REPORT_OFF);

// eza el user mesh 3amel login, redirect 3al login page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['email'];
$error = ""; // fadi = ma fi error

// jeeb el ID taba3 el user mn el email
$stmt = $db->prepare("SELECT UserID FROM users WHERE Email = ?"); // prepare statements to prevent SQL injection and lets us bind parameters '?' to the query
$stmt->bind_param("s", $email); //attaches $email mahal ? bl query 's' -> string
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); // return associative array
$user_id = $user['UserID'];

// select awal 3 stores taba3 el user
$stmt = $db->prepare("SELECT StoreID, StoreName, PageID FROM shops WHERE OwnerID = ? ORDER BY StoreID ASC LIMIT 3");
$stmt->bind_param("i", $user_id); //attaches $user_id mahal ? bl query 'i' -> integer
$stmt->execute();
$shops = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); // return associative array

// eza el user kabas 3ala Save aw Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $action = $_POST['action'];
    $store_id = $_POST['store_id']; // "new" eza store jdid, gher heik el ID taba3o

    // ---- Delete ----
    if ($action == 'delete') {
        // mnshel bas eza el store taba3 el user (ma bye2dar yshil store 7ada gheru)
        $stmt = $db->prepare("DELETE FROM shops WHERE StoreID = ? AND OwnerID = ?");
        $stmt->bind_param("ii", $store_id, $user_id); //attaches $store_id, $user_id mahal ? bl query 'i' -> integer
        $stmt->execute();

        header("Location: dashboard.php");
        exit;
    }

    // ---- Create aw Edit ----
    $name = trim($_POST['shop_name']);
    $slug = strtolower(trim($_POST['menu_link']));

    // el link bye2dar ykoon fi bas a7ruf w ar2am w dashes
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
        $error = "Menu link can only have letters, numbers and dashes.";
    }
    // el max 3 stores
    else if ($store_id == 'new' && count($shops) >= 3) {
        $error = "You can only have 3 stores.";
    } else {

        // mnshuf eza el link already mawjoud 3and store tene
        // (StoreID != ? 3shan ma yn3add el store nafso taken lamma na3mel edit)
        $check_id = ($store_id == 'new') ? 0 : $store_id;
        $stmt = $db->prepare("SELECT StoreID FROM shops WHERE PageID = ? AND StoreID != ?");
        $stmt->bind_param("si", $slug, $check_id); //attaches $slug, $check_id mahal ? bl query 's' -> string, 'i' -> integer
        $stmt->execute();
        $taken = $stmt->get_result()->fetch_assoc(); // returns associative array

        if ($taken) {
            $error = "This menu link is already taken, try another one.";
        } else if ($store_id == 'new') {

            // store jdid
            $stmt = $db->prepare("INSERT INTO shops (StoreName, PageID, OwnerID) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $name, $slug, $user_id); //attaches $name, $slug, $user_id mahal ? bl query 'ssi' -> string, string, integer

            if ($stmt->execute()) {
                header("Location: dashboard.php?store_id=" . $db->insert_id . "&saved=1");
                exit;
            } else {
                // el db ma ra2et tsajjel el store, mnhki el sabab
                $error = "Could not create the store: " . $db->error;
            }
        } else {

            // edit lal store el mawjoud
            $stmt = $db->prepare("UPDATE shops SET StoreName = ?, PageID = ? WHERE StoreID = ? AND OwnerID = ?");
            $stmt->bind_param("ssii", $name, $slug, $store_id, $user_id); //attaches $name, $slug, $store_id, $user_id mahal ? bl query

            if ($stmt->execute()) {
                header("Location: dashboard.php?store_id=" . $store_id . "&saved=1");
                exit;
            } else {
                $error = "Could not save the store: " . $db->error;
            }
        }
    }
}

// awel store by default (aw wala shi eza ma 3ando stores)
$selected = $shops[0] ?? null;

// eza fi error mnrajje3 nafs el store illi ken 3am yshtaghel 3alayh
$wanted = $_GET['store_id'] ?? '';
if ($error != "") {
    $wanted = $_POST['store_id'];
}

// ma fi create jdid eza 3ando 3 stores
if ($wanted == 'new' && count($shops) < 3) {
    $selected = null;
} else if ($wanted != '') {
    // mn3mel loop 3al stores taba3 el user bas, 3shan ma yfta7 store taba3 7ada tene
    foreach ($shops as $shop) {
        if ($shop['StoreID'] == $wanted) {
            $selected = $shop;
        }
    }
}

// el values elle bdna nbayno bl inputs
$shop_name = $selected['StoreName'] ?? '';
$menu_link = $selected['PageID'] ?? '';


if ($error != "") {
    $shop_name = $_POST['shop_name'];
    $menu_link = $_POST['menu_link'];
}

// save el store bl session 3ashen el items page
if ($selected) {
    $_SESSION['store_id'] = $selected['StoreID'];
}

// link el menu w link el QR (bas mnbaddel el data bl api link)
$menu_url = "https://localhost/webpr/menu.php?link=" . $menu_link;
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($menu_url) . "&download=1";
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
                <a class="nav-link" href="items.html">Items</a>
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

                <!-- el error (bi bayen bas eza fi meshkle) -->
                <?php if ($error != ""): ?>
                    <p style="color: red;"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <!-- shows "saved" ba3d ma n3ml save store (bas eza fi saved bl link) -->
                <?php if (isset($_GET['saved'])): ?>
                    <p style="color: green;">Store saved.</p>
                <?php endif; ?>

                <!-- Choose store: form bel GET, lamma tghayyer el store bte3mel submit -->
                <form method="get" action="dashboard.php">
                    <label for="store-select">Choose a store</label>
                    <select id="store-select" name="store_id" onchange="this.form.submit()">
                        <?php foreach ($shops as $shop): ?>
                            <option value="<?= $shop['StoreID'] ?>" <?= ($selected && $shop['StoreID'] == $selected['StoreID']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($shop['StoreName']) ?>
                            </option>
                        <?php endforeach; ?>

                        <!-- bayen bas lamma el user 3am ye3mel store jdid -->
                        <?php if (!$selected): ?>
                            <option value="new" selected>New store</option>
                        <?php endif; ?>
                    </select>
                </form>

                <!-- zer el store jdid (bayen bas eza a2al men 3 stores) -->
                <?php if (count($shops) < 3): ?>
                    <a class="button button-small new-store" href="dashboard.php?store_id=new">+ New store</a>
                <?php else: ?>
                    <p class="store-limit">You have 3 stores. Delete one to create a new one.</p>
                <?php endif; ?>

                <!-- Create / Edit / Delete form -->
                <form method="post" action="dashboard.php">

                    <!-- ID el store (aw "new" eza store jdid) -->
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

                    <!-- el Delete bi bayen bas eza el store mawjoud -->
                    <?php if ($selected): ?>
                        <button type="submit" name="action" value="delete" class="button button-small button-delete"
                            onclick="return confirm('Delete this store?')">
                            Delete</button>
                    <?php endif; ?>
                </form>
            </div>

            <!-- el QR bayen bas eza fi store msayav -->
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