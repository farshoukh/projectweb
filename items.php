<?php
// Run the menu handler before sending HTML so it can redirect after a save.
require  'includes/items-data.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu items | QR2Menu</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/items.css">
    <link rel="stylesheet" href="css/navigation.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="items-page">
    <?php
    $navPage = 'items';
    $navStore = $shop;
    $navIsSuperAdmin = (int) $account['IsSuperAdmin'] === 1;
    include 'includes/dashboard-nav.php';
    ?>

    <main class="items-main container">
        <div class="items-heading">
            <div>
                <h1>Menu items</h1>
                <p>Changes appear on your public QR menu.</p>
            </div>
            <?php if ($shop): ?>
                <div class="items-actions">
                    <a class="items-button" href="<?= itemsEscape($menu_url) ?>">
                        View menu
                    </a>
                    <a class="items-button items-button--primary" href="<?= itemsEscape(itemsUrl($storeId, 'add-category')) ?>">
                        <span class="items-plus">+</span> Add category
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- A menu belongs to a store, so an account without stores starts here. -->
        <?php if (!$shop): ?>
            <?php if ($error): ?>
                <p class="items-message items-message--error" role="alert"><?= itemsEscape($error) ?></p>
            <?php endif; ?>
            <section class="items-empty items-panel">
                <span class="items-mark"><span class="items-shop-icon"></span></span>
                <h2>No stores yet</h2>
                <p>Create a store to start building its menu.</p>
                <a class="items-button items-button--primary" href="dashboard.php?store_id=new">
                    <span class="items-plus">+</span> Create a store
                </a>
            </section>
        <?php else: ?>
            <div class="items-layout">
                <aside class="items-sidebar items-panel">
                    <section>
                        <h2>Your Stores</h2>
                        <ul class="items-store-list">
                            <?php foreach ($shops as $ownedShop): ?>
                                <?php $ownedStoreId = (int) $ownedShop['StoreID']; ?>
                                <li>
                                    <a href="<?= itemsEscape(itemsUrl($ownedStoreId)) ?>">
                                        <span class="items-shop-icon"></span>
                                        <span><?= itemsEscape($ownedShop['StoreName']) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                    <?php if ($categories): ?>
                        <!-- Category links jump to the matching section on this page. -->
                        <section class="items-category-nav">
                            <h2>Categories</h2>
                            <ul>
                                <?php foreach ($categories as $menuCategoryId => $menuCategory): ?>
                                    <li>
                                        <a href="#category-<?= $menuCategoryId ?>">
                                            <span><?= itemsEscape($menuCategory['name']) ?></span>
                                            <span class="items-nav-count" ><?= count($menuCategory['items']) ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>
                </aside>

                <div class="items-workspace">
                    <section class="items-overview items-panel">
                        <div>
                            <h2><?= itemsEscape($shop['StoreName']) ?></h2>
                            <p>
                                <?= count($categories) ?> <?= count($categories) === 1 ? 'category' : 'categories' ?>
                                <span class="items-count-divider" ></span>
                                <?= $itemCount ?> <?= $itemCount === 1 ? 'item' : 'items' ?>
                            </p>
                        </div>
                        <!-- The search field is a disabled placeholder and has no form to submit. -->
                        <label class="items-search">
                            <span class="items-visually-hidden">Search items</span>
                            <span class="items-search-icon" ></span>
                            <input type="search" placeholder="Search items" disabled>
                        </label>
                    </section>

                    <!-- Saved changes redirect here with a one-time message from the session. -->
                    <?php if ($notice): ?>
                        <p class="items-message" id="menu-notice" role="status"><?= itemsEscape($notice) ?></p>
                    <?php endif; ?>
                    <?php if ($error && !$showEditor): ?>
                        <p class="items-message items-message--error" role="alert"><?= itemsEscape($error) ?></p>
                    <?php endif; ?>

                    <!-- One editor handles category and item forms, including delete confirmation. -->
                    <?php if ($showEditor): ?>
                        <?php
                        $cancelUrl = $storeUrl . ($category ? '#category-' . $categoryId : '');
                        $editorUrl = itemsUrl($storeId, $action, $categoryId, $itemId);
                        $deleteUrl = itemsUrl($storeId, $editingCategory ? 'delete-category' : 'delete-item', $categoryId, $itemId);
                        ?>
                        <section class="items-editor items-panel" id="menu-editor">
                            <div class="items-editor-heading">
                                <h2><?= itemsEscape($editorTitle) ?></h2>
                                <?php if (!$editingCategory): ?>
                                    <p><?= itemsEscape($category['name']) ?></p>
                                <?php endif; ?>
                            </div>
                            <?php if ($error): ?>
                                <p class="items-message items-message--error" role="alert"><?= itemsEscape($error) ?></p>
                            <?php endif; ?>
                            <!-- Multipart forms send the photo separately from the text fields. -->
                            <form method="post" action="<?= itemsEscape($editorUrl) ?>" enctype="multipart/form-data">
                                <input type="hidden" name="token" value="<?= itemsEscape($token) ?>">
                                <?php if ($deleting): ?>
                                    <p class="items-delete-copy">
                                        Remove <strong><?= itemsEscape($name) ?></strong> from the public menu?
                                        <?php if ($editingCategory && count($category['items']) === 1): ?>
                                            This will also delete the item in this category.
                                        <?php elseif ($editingCategory && $category['items']): ?>
                                            This will also delete all <?= count($category['items']) ?> items in this category.
                                        <?php endif; ?>
                                    </p>
                                <?php else: ?>
                                    <div class="items-fields">
                                        <label>
                                            <?= $editingCategory ? 'Category name' : 'Item name' ?>
                                            <input name="name" type="text" maxlength="<?= $editingCategory ? 100 : 150 ?>"
                                                value="<?= itemsEscape($name) ?>" required>
                                        </label>
                                        <?php if (!$editingCategory): ?>
                                            <label>
                                                Price
                                                <span class="items-price-field">
                                                    <span >$</span>
                                                    <input name="price" type="text" inputmode="decimal"
                                                        pattern="(?:[0-9]{1,8}(?:\.[0-9]{1,2})?|\.[0-9]{1,2})"
                                                        title="Enter dollars and up to two decimal places."
                                                        value="<?= itemsEscape($price) ?>" placeholder="0.00" required>
                                                </span>
                                            </label>
                                            <label class="items-field-wide">
                                                Description
                                                <textarea name="description" maxlength="1000" rows="3"><?= itemsEscape($description) ?></textarea>
                                            </label>
                                            <div class="items-field-wide">
                                                <label>
                                                    <?= $currentImagePath === '' ? 'Item photo' : 'Replace photo' ?>
                                                    <input name="image" type="file" accept="image/jpeg,image/png,image/webp"
                                                      >
                                                </label>
                                                <p class="items-photo-hint" id="items-photo-hint">JPEG, PNG, or WebP, up to 5 MB.</p>
                                                <?php if ($currentImagePath !== ''): ?>
                                                    <div class="items-current-photo">
                                                        <?php if ($currentImageUrl !== null): ?>
                                                            <img src="<?= itemsEscape($currentImageUrl) ?>" alt="Current item photo">
                                                        <?php endif; ?>
                                                        <label>
                                                            <input type="checkbox" name="remove_image" value="1" <?= $removeImage ? 'checked' : '' ?>>
                                                            Remove current photo
                                                        </label>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="items-editor-actions">
                                    <?php if ($deleting): ?>
                                        <button class="items-button items-button--danger" type="submit"><?= itemsEscape($editorTitle) ?></button>
                                    <?php else: ?>
                                        <button class="items-button items-button--primary" type="submit">
                                            <?= $adding ? itemsEscape($editorTitle) : 'Save changes' ?>
                                        </button>
                                    <?php endif; ?>
                                    <a class="items-button" href="<?= itemsEscape($cancelUrl) ?>">Cancel</a>
                                    <?php if (!$adding && !$deleting): ?>
                                        <a class="items-button items-button--delete-link" href="<?= itemsEscape($deleteUrl) ?>">
                                            <?= $editingCategory ? 'Delete category' : 'Delete item' ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </section>
                    <?php endif; ?>

                    <?php if (!$categories): ?>
                        <section class="items-empty items-panel">
                            <h2>No categories yet</h2>
                            <p>Add a category such as Burgers or Drinks to start organizing this menu.</p>
                        </section>
                    <?php endif; ?>

                    <!-- The data file groups items by category so each menu section can use one loop. -->
                    <?php foreach ($categories as $menuCategoryId => $menuCategory): ?>
                        <?php $categoryItemCount = count($menuCategory['items']); ?>
                        <section class="items-category items-panel" id="category-<?= $menuCategoryId ?>">
                            <div class="items-category-header">
                                <div class="items-category-title">
                                    <h2><?= itemsEscape($menuCategory['name']) ?></h2>
                                    <p><?= $categoryItemCount ?> <?= $categoryItemCount === 1 ? 'item' : 'items' ?></p>
                                </div>
                                <div class="items-actions">
                                    <a class="items-button items-button--compact items-button--quiet"
                                        href="<?= itemsEscape(itemsUrl($storeId, 'edit-category', $menuCategoryId)) ?>">Edit category</a>
                                    <a class="items-button items-button--compact items-button--tinted"
                                        href="<?= itemsEscape(itemsUrl($storeId, 'add-item', $menuCategoryId)) ?>">
                                        <span class="items-plus">+</span> Add item
                                    </a>
                                </div>
                            </div>
                            <?php if ($menuCategory['items']): ?>
                                <ul class="items-rows">
                                    <?php foreach ($menuCategory['items'] as $menuItemId => $menuItem): ?>
                                        <?php $imageUrl = menuImageUrl($menuItem['ImageURL']); ?>
                                        <li class="items-row">
                                            <div class="items-thumbnail">
                                                <?php if ($imageUrl !== null): ?>
                                                    <img src="<?= itemsEscape($imageUrl) ?>" alt="" loading="lazy" decoding="async">
                                                <?php endif; ?>
                                            </div>
                                            <div class="items-row-copy">
                                                <h3><?= itemsEscape($menuItem['ItemName']) ?></h3>
                                                <?php if (($menuItem['Description'] ?? '') !== ''): ?>
                                                    <p><?= itemsEscape($menuItem['Description']) ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <span class="items-price">$<?= number_format((float) $menuItem['Price'], 2) ?></span>
                                            <a class="items-button items-button--compact items-row-edit"
                                                href="<?= itemsEscape(itemsUrl($storeId, 'edit-item', $menuCategoryId, $menuItemId)) ?>">
                                                <span class="items-pencil"></span> Edit
                                                <span class="items-visually-hidden"><?= itemsEscape($menuItem['ItemName']) ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="items-empty-category">No items in this category yet.</p>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>
    <script src="script.js"></script>
</body>
</html>
