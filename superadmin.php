<?php
require 'includes/superadmin-auth.php';
require 'includes/items-images.php';

$notice = $_SESSION['superadmin_notice'] ?? '';
unset($_SESSION['superadmin_notice']);

$selected_user = null;
$selected_store = null;
$show_stores = ($_GET['view'] ?? '') === 'stores' || isset($_GET['user_id']) || isset($_GET['store_id']);
$heading = 'Users';
$error = '';

// A user ID narrows the store list to one owner.
if (isset($_GET['user_id'])) {
    $user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT) ?: null;
    $stmt = $conn->prepare('SELECT FullName FROM users WHERE UserID = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $selected_user = $stmt->get_result()->fetch_assoc();

    if (!$selected_user) {
        $error = 'User not found.';
    }
}

// The route selects one store's menu, a list of stores, or the list of users.
if ($error === '' && isset($_GET['store_id'])) {
    $store_id = filter_input(INPUT_GET, 'store_id', FILTER_VALIDATE_INT) ?: null;
    $stmt = $conn->prepare('SELECT StoreName, PageID, OwnerID FROM shops WHERE StoreID = ?');
    $stmt->bind_param('i', $store_id);
    $stmt->execute();
    $selected_store = $stmt->get_result()->fetch_assoc();

    // A store opened from a user's list must belong to that user.
    if ($selected_user && (!$selected_store || (int) $selected_store['OwnerID'] !== $user_id)) {
        $error = 'Store not found for this user.';
    } elseif (!$selected_store) {
        $error = 'Store not found.';
    } else {
        $heading = $selected_store['StoreName'];
        $stmt = $conn->prepare('SELECT CategoryID, CategoryName FROM categories WHERE StoreID = ? ORDER BY CategoryID ASC');
        $stmt->bind_param('i', $store_id);
        $stmt->execute();
        $categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
} elseif ($selected_user) {
    $heading = 'Stores for ' . $selected_user['FullName'];
    $stmt = $conn->prepare('SELECT StoreID, StoreName, PageID FROM shops WHERE OwnerID = ? ORDER BY StoreID ASC');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $shops = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} elseif ($error === '' && $show_stores) {
    $heading = 'Stores';
    $sql = 'SELECT shops.StoreID, shops.StoreName, shops.PageID, shops.OwnerID, users.FullName
            FROM shops JOIN users ON shops.OwnerID = users.UserID
            ORDER BY shops.StoreID ASC';
    $shops = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
} elseif ($error === '') {
    // Count stores while keeping users who have no stores yet.
    $sql = 'SELECT users.UserID, users.FullName, users.Email, COUNT(shops.StoreID) AS StoreCount
            FROM users LEFT JOIN shops ON users.UserID = shops.OwnerID
            GROUP BY users.UserID, users.FullName, users.Email
            ORDER BY users.UserID ASC';
    $users = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

if ($error !== '') {
    http_response_code(404);
    $heading = $show_stores ? 'Stores' : 'Users';
    $selected_store = null;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($heading) ?> - QR2Menu Superadmin</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
</head>

<body class="superadmin-page">
    <?php include 'includes/superadmin-sidebar.php'; ?>

    <main class="superadmin">
        <!-- Keep a route back to the list that opened this record. -->
        <?php if (isset($_GET['user_id']) || isset($_GET['store_id'])): ?>
            <nav class="admin-path">
                <?php if (isset($_GET['user_id'])): ?>
                    <a href="superadmin.php">&larr; Users</a>
                    <?php if ($selected_user && isset($_GET['store_id'])): ?>
                        <span>/</span>
                        <a href="superadmin.php?user_id=<?= $user_id ?>">
                            Stores for <?= htmlspecialchars($selected_user['FullName']) ?>
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="superadmin.php?view=stores">&larr; Stores</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

        <div class="admin-heading">
            <div>
                <h1><?= htmlspecialchars($heading) ?></h1>
                <?php if ($error === '' && !$selected_store): ?>
                    <p class="admin-count">
                        <?php if ($show_stores): ?>
                            <?= count($shops) ?>         <?= count($shops) === 1 ? 'store' : 'stores' ?>
                        <?php else: ?>
                            <?= count($users) ?>         <?= count($users) === 1 ? 'user' : 'users' ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
            <?php if ($selected_store): ?>
                <a class="button button-small" href="menu.php?link=<?= rawurlencode($selected_store['PageID']) ?>">
                    View public menu
                </a>
            <?php endif; ?>
        </div>

        <?php if ($notice !== ''): ?>
            <p class="form-success"><?= htmlspecialchars($notice) ?></p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="admin-empty"><?= htmlspecialchars($error) ?></p>
        <?php elseif ($selected_store): ?>
            <h2 class="admin-section-title">Categories and items</h2>

            <?php if (count($categories) === 0): ?>
                <p class="admin-empty">This store has no categories yet.</p>
            <?php endif; ?>

            <div class="categories admin-menu">
                <?php foreach ($categories as $category): ?>
                    <?php
                    // Load the items for this category, just like the Items page.
                    $stmt = $conn->prepare('SELECT ItemName, Description, Price, ImageURL FROM menu_items WHERE CategoryID = ? ORDER BY ItemID ASC');
                    $stmt->bind_param('i', $category['CategoryID']);
                    $stmt->execute();
                    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    ?>

                    <section class="category-card">
                        <div class="category-header">
                            <h3><?= htmlspecialchars($category['CategoryName']) ?></h3>
                        </div>

                        <?php if (count($items) === 0): ?>
                            <p class="item">This category has no items yet.</p>
                        <?php endif; ?>

                        <?php foreach ($items as $item): ?>
                            <?php $imageUrl = menuImageUrl($item['ImageURL']); ?>
                            <div class="item">
                                <?php if ($imageUrl !== null): ?>
                                    <img src="<?= htmlspecialchars($imageUrl) ?>" alt="" class="item-image" loading="lazy"
                                        referrerpolicy="no-referrer">
                                <?php endif; ?>
                                <div class="item-info">
                                    <h4><?= htmlspecialchars($item['ItemName']) ?></h4>
                                    <p><?= htmlspecialchars($item['Description'] ?? '') ?></p>
                                </div>
                                <span class="item-price">$<?= $item['Price'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php elseif ($show_stores): ?>
            <?php if ($shops === []): ?>
                <p class="admin-empty"><?= $selected_user ? 'This user has no stores yet.' : 'No stores yet.' ?></p>
            <?php else: ?>
                <div class="admin-table-panel">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Store</th>
                                <?php if (!$selected_user): ?>
                                    <th scope="col">Owner</th>
                                <?php endif; ?>
                                <th scope="col" class="admin-table-action">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($shops as $shop): ?>
                                <?php
                                $store_link = 'superadmin.php?view=stores&store_id=' . $shop['StoreID'];
                                $edit_link = 'superadmin-edit.php?store_id=' . $shop['StoreID'];
                                // Preserve the user's store list as context when opening or editing a store.
                                if ($selected_user) {
                                    $store_link .= '&user_id=' . $user_id;
                                    $edit_link .= '&from_user=1';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($shop['StoreName']) ?></strong>
                                        <span class="admin-cell-detail"><?= htmlspecialchars($shop['PageID']) ?></span>
                                    </td>
                                    <?php if (!$selected_user): ?>
                                        <td class="admin-table-meta">
                                            <span class="admin-table-label">Owner</span>
                                            <a class="admin-table-link" href="superadmin.php?user_id=<?= $shop['OwnerID'] ?>">
                                                <?= htmlspecialchars($shop['FullName']) ?>
                                            </a>
                                        </td>
                                    <?php endif; ?>
                                    <td class="admin-table-action">
                                        <div class="admin-row-actions">
                                            <a class="admin-action-link" href="<?= htmlspecialchars($store_link) ?>">View items</a>
                                            <a class="admin-action-link" href="<?= htmlspecialchars($edit_link) ?>">Edit</a>
                                            <a class="admin-action-link admin-delete-link"
                                                href="<?= htmlspecialchars($edit_link . '&delete=1') ?>">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="admin-table-panel">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">User</th>
                            <th scope="col">Stores</th>
                            <th scope="col" class="admin-table-action">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php $edit_link = 'superadmin-edit.php?user_id=' . $user['UserID']; ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($user['FullName']) ?></strong>
                                    <span class="admin-cell-detail"><?= htmlspecialchars($user['Email']) ?></span>
                                </td>
                                <td class="admin-table-meta">
                                    <span class="admin-table-label">Stores</span>
                                    <?= $user['StoreCount'] ?>
                                </td>
                                <td class="admin-table-action">
                                    <div class="admin-row-actions">
                                        <a class="admin-action-link" href="superadmin.php?user_id=<?= $user['UserID'] ?>">View
                                            stores</a>
                                        <a class="admin-action-link" href="<?= htmlspecialchars($edit_link) ?>">Edit</a>
                                        <?php if ((int) $user['UserID'] !== $admin_id): ?>
                                            <a class="admin-action-link admin-delete-link"
                                                href="<?= htmlspecialchars($edit_link . '&delete=1') ?>">Delete</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>

</html>