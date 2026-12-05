<?php // The parent page sets $show_stores to select the active navigation link. ?>
<?php if (!isset($show_stores)) {
    return;
} ?>
<aside class="admin-sidebar">
    <div class="admin-sidebar-header">
        <a class="brand admin-brand" href="home.php">
            <img src="assets/logo.png" alt="" class="brand-logo">
            <span>qr<span class="brand-two">2</span>menu</span>
        </a>
        <!-- JavaScript reveals this control when it can toggle the sidebar on small screens. -->
        <button class="admin-menu-toggle" type="button" hidden>
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>

    <div class="admin-sidebar-content">
        <nav class="admin-sidebar-links">
            <a class="admin-sidebar-link <?= !$show_stores ? 'active' : '' ?>" href="superadmin.php">Users</a>
            <a class="admin-sidebar-link <?= $show_stores ? 'active' : '' ?>"
                href="superadmin.php?view=stores">Stores</a>
        </nav>

        <div class="admin-sidebar-footer">
            <a class="admin-sidebar-link" href="dashboard.php">Dashboard</a>
            <a class="admin-sidebar-link" href="logout.php">Log out</a>
        </div>
    </div>
</aside>

<script src="script.js"></script>