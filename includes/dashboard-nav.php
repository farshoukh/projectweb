<?php
// Carry the selected store between its dashboard, Items page, and public menu.
$navStoreId = (int) ($navStore['StoreID'] ?? 0);
$navStoresUrl = 'dashboard.php' . ($navStoreId ? '?store_id=' . $navStoreId : '');
$navItemsUrl = 'items.php' . ($navStoreId ? '?store=' . $navStoreId : '');
?>
<header class="site-header management-header">
    <nav class="navbar container">
        <a class="brand" href="home.php">
            <img src="assets/logo.png" alt="" class="brand-logo">
            <span>qr<span class="brand-two">2</span>menu</span>
        </a>

        <div class="nav-links">
            <a class="nav-link" href="home.php">Home</a>
            <a class="nav-link<?= $navPage === 'stores' ? ' active' : '' ?>" href="<?= $navStoresUrl ?>">Stores</a>
            <a class="nav-link<?= $navPage === 'items' ? ' active' : '' ?>" href="<?= $navItemsUrl ?>">Items</a>
            <?php if ($navStore): ?>
                <a class="nav-link" href="menu.php?link=<?= rawurlencode($navStore['PageID']) ?>">Public menu</a>
            <?php endif; ?>
            <?php if ($navIsSuperAdmin): ?>
                <a class="nav-link" href="superadmin.php">Superadmin</a>
            <?php endif; ?>
        </div>

        <div class="nav-actions">
            <a class="button button-small" href="logout.php">Log out</a>
            <button class="menu-toggle" type="button" title="Toggle navigation" hidden>
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>
</header>
