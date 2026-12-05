<?php
require 'includes/superadmin-auth.php';
require 'includes/items-images.php';

// One page edits or deletes either a store or a user, depending on the URL.
$show_stores = isset($_GET['store_id']);
$deleting = ($_GET['delete'] ?? '') === '1';
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';
$record_type = $show_stores ? 'Store' : 'User';
$record_key = $show_stores ? 'store_id' : 'user_id';
$record_id = filter_input(INPUT_GET, $record_key, FILTER_VALIDATE_INT);
$back_url = $show_stores ? 'superadmin.php?view=stores' : 'superadmin.php';
$back_label = $show_stores ? 'Stores' : 'Users';
$heading = ($deleting ? 'Delete ' : 'Edit ') . strtolower($record_type);
$error = '';
$record = null;
$own_account = !$show_stores && $record_id === $admin_id;

// Verify that a submitted form came from the current admin session.
$_SESSION['superadmin_token'] ??= bin2hex(random_bytes(32));
if ($submitted) {
    $token = (string) filter_input(INPUT_POST, 'token');
    if (!hash_equals($_SESSION['superadmin_token'], $token)) {
        http_response_code(403);
        exit('Please reopen the Superadmin page and try again.');
    }
}

try {
    if ($submitted) {
        $conn->begin_transaction();

        // Keep the signed-in admin account in place while this change is saved.
        $stmt = $conn->prepare('SELECT UserID FROM users WHERE UserID = ? AND IsSuperAdmin = 1 FOR UPDATE');
        $stmt->bind_param('i', $admin_id);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            $conn->rollback();
            http_response_code(403);
            exit('This page is only for superadmins.');
        }
    }

    // A submission locks the target row while the page validates and saves it.
    $sql = $show_stores
        ? 'SELECT StoreName, PageID, OwnerID FROM shops WHERE StoreID = ?'
        : 'SELECT FullName, Email FROM users WHERE UserID = ?';
    if ($submitted) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $record_id);
    $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc();

    if (!$record) {
        http_response_code(404);
        $error = $record_type . ' not found.';
    } else {
        $name = $show_stores ? $record['StoreName'] : $record['FullName'];
        $email = $record['Email'] ?? '';
        $menu_link = $record['PageID'] ?? '';

        if ($show_stores && isset($_GET['from_user'])) {
            $back_url = 'superadmin.php?user_id=' . $record['OwnerID'];
            $back_label = 'User stores';
        }

        if ($deleting && $own_account) {
            http_response_code(403);
            $error = 'You cannot delete your own account while signed in.';
        } elseif ($submitted && !$deleting) {
            $name = trim((string) filter_input(INPUT_POST, 'name'));

            if ($show_stores) {
                $menu_link = strtolower(trim((string) filter_input(INPUT_POST, 'menu_link')));
                if ($name === '' || mb_strlen($name) > 150) {
                    $error = 'Enter a store name of up to 150 characters.';
                } elseif (!preg_match('/^[a-z0-9-]{1,32}$/', $menu_link)) {
                    $error = 'Use up to 32 letters, numbers and dashes for the menu link.';
                }
            } else {
                $email = trim((string) filter_input(INPUT_POST, 'email'));
                if ($name === '' || mb_strlen($name) > 100) {
                    $error = 'Enter a full name of up to 100 characters.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
                    $error = 'Enter a valid email address of up to 150 characters.';
                }
            }
        }
    }

    // Apply only a valid submission. A regular page visit stops at displaying the form.
    if ($submitted && $error !== '') {
        $conn->rollback();
    } elseif ($submitted) {
        $photosToRemove = [];
        if ($deleting) {
            $photosToRemove = menuImagesForDeletion($conn, $record_id, $show_stores);
            $sql = $show_stores ? 'DELETE FROM shops WHERE StoreID = ?' : 'DELETE FROM users WHERE UserID = ?';
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $record_id);
        } elseif ($show_stores) {
            $stmt = $conn->prepare('UPDATE shops SET StoreName = ?, PageID = ? WHERE StoreID = ?');
            $stmt->bind_param('ssi', $name, $menu_link, $record_id);
        } else {
            $stmt = $conn->prepare('UPDATE users SET FullName = ?, Email = ? WHERE UserID = ?');
            $stmt->bind_param('ssi', $name, $email, $record_id);
        }

        $stmt->execute();
        $conn->commit();
        foreach ($photosToRemove as $photo) {
            removeMenuImage($photo);
        }

        // The listing displays this message after the redirect.
        $_SESSION['superadmin_notice'] = $record_type . ($deleting ? ' deleted.' : ' saved.');
        header('Location: ' . $back_url, true, 303);
        exit;
    }
} catch (mysqli_sql_exception $e) {
    if ($submitted) {
        $conn->rollback();
    }

    // MySQL uses error 1062 when a value conflicts with a unique column.
    if ($e->getCode() === 1062) {
        $error = $show_stores ? 'This menu link is already taken.' : 'This email address is already in use.';
    } else {
        $error = 'Could not complete this request. Please try again.';
    }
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
        <nav class="admin-path">
            <a href="<?= htmlspecialchars($back_url) ?>">&larr; <?= $back_label ?></a>
        </nav>

        <div class="admin-heading">
            <h1><?= htmlspecialchars($heading) ?></h1>
        </div>

        <section class="admin-edit-panel">
            <?php if ($error !== ''): ?>
                <p class="form-error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <?php if ($record && !($deleting && $own_account)): ?>
                <form method="post" class="admin-edit-form">
                    <input type="hidden" name="token" value="<?= $_SESSION['superadmin_token'] ?>">

                    <?php if ($deleting): ?>
                        <h2><?= htmlspecialchars($name) ?></h2>
                        <?php if ($show_stores): ?>
                            <p>Deleting this store also deletes its categories and menu items.</p>
                        <?php else: ?>
                            <p>Deleting this user also deletes their stores, categories, and menu items.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <label for="record-name"><?= $show_stores ? 'Store name' : 'Full name' ?></label>
                        <input id="record-name" type="text" name="name" value="<?= htmlspecialchars($name) ?>"
                            maxlength="<?= $show_stores ? 150 : 100 ?>" required>

                        <?php if ($show_stores): ?>
                            <label for="menu-link">Menu link</label>
                            <input id="menu-link" type="text" name="menu_link" value="<?= htmlspecialchars($menu_link) ?>"
                                maxlength="32" pattern="[a-zA-Z0-9\-]+" required>
                            <p class="admin-cell-detail">Use letters, numbers, and dashes. A new link needs a new QR code.</p>
                        <?php else: ?>
                            <label for="record-email">Email</label>
                            <input id="record-email" type="email" name="email" value="<?= htmlspecialchars($email) ?>"
                                maxlength="150" required>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="admin-edit-actions">
                        <?php if ($deleting): ?>
                            <button type="submit" class="button button-small admin-confirm-delete">
                                Delete <?= strtolower($record_type) ?>
                            </button>
                        <?php else: ?>
                            <button type="submit" class="button button-small">Save changes</button>
                        <?php endif; ?>
                        <a class="admin-table-link" href="<?= htmlspecialchars($back_url) ?>">Cancel</a>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>

</html>