<?php

// Resume the session before checking whether the visitor signed in.
session_start();

if (!isset($_SESSION['loggedin'], $_SESSION['user_id']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.html');
    exit;
}

require 'db.php';
require 'items-images.php';

// Keep the selected store in menu links. An editor link also jumps to the form.
function itemsUrl(int $storeId, string $action = '', int $categoryId = 0, int $itemId = 0): string
{
    $query = array_filter([
        'store' => $storeId,
        'action' => $action,
        'category' => $categoryId,
        'item' => $itemId,
    ]);

    $queryString = $query ? '?' . http_build_query($query) : '';

    return 'items.php' . $queryString . ($action === '' ? '' : '#menu-editor');
}

// Escape menu text and links at the point where the template outputs HTML.
function itemsEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// A session can outlive a deleted user account. Check that the account still exists.
$userId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT IsSuperAdmin FROM users WHERE UserID = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();
if (!$account) {
    header('Location: logout.php');
    exit;
}

$stmt = $conn->prepare('SELECT StoreID, StoreName, PageID FROM shops WHERE OwnerID = ? ORDER BY StoreID');
$stmt->bind_param('i', $userId);
$stmt->execute();
$shops = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Default to the first store and accept a requested ID only from this owner's list.
$requestedStore = (int) filter_input(INPUT_GET, 'store', FILTER_VALIDATE_INT);
$shop = $shops[0] ?? null;
foreach ($shops as $ownedShop) {
    if ((int) $ownedShop['StoreID'] === $requestedStore) {
        $shop = $ownedShop;
        break;
    }
}

$storeId = (int) ($shop['StoreID'] ?? 0);
// A relative URL uses the same web origin as the Items page.
$menu_url = $shop ? 'menu.php?link=' . rawurlencode($shop['PageID']) : null;
$storeUrl = itemsUrl($storeId);
$categories = [];
$itemCount = 0;
if ($shop) {
    // LEFT JOIN includes empty categories. Group the resulting rows by category ID.
    $stmt = $conn->prepare('SELECT c.CategoryID, c.CategoryName, i.ItemID, i.ItemName, i.Description, i.Price, i.ImageURL
                            FROM categories c
                            LEFT JOIN menu_items i ON i.CategoryID = c.CategoryID
                            WHERE c.StoreID = ?
                            ORDER BY c.CategoryID, i.ItemID');
    $stmt->bind_param('i', $storeId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $categories[$row['CategoryID']] ??= ['name' => $row['CategoryName'], 'items' => []];
        if ($row['ItemID'] !== null) {
            $categories[$row['CategoryID']]['items'][$row['ItemID']] = $row;
            $itemCount++;
        }
    }
}

// Keep a token in the session to protect forms from cross-site requests.
$_SESSION['items_token'] ??= bin2hex(random_bytes(32));
$token = $_SESSION['items_token'];
$notice = '';
if (($_SESSION['items_notice']['store'] ?? null) === $storeId) {
    // Consume the success message the first time this store is shown after saving.
    $notice = $_SESSION['items_notice']['message'];
    unset($_SESSION['items_notice']);
}

// The URL selects an editor. Check its target against the selected store's menu.
$action = (string) filter_input(INPUT_GET, 'action');
$categoryId = (int) filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$itemId = (int) filter_input(INPUT_GET, 'item', FILTER_VALIDATE_INT);
$category = $categories[$categoryId] ?? null;
$item = $category['items'][$itemId] ?? null;
$editorTitle = match ($action) {
    'add-category' => 'Add category',
    'edit-category' => 'Edit category',
    'delete-category' => 'Delete category',
    'add-item' => 'Add item',
    'edit-item' => 'Edit item',
    'delete-item' => 'Delete item',
    default => '',
};
$editorTargetExists = match ($action) {
    'add-category' => true,
    'edit-category', 'delete-category', 'add-item' => $category !== null,
    'edit-item', 'delete-item' => $item !== null,
    default => false,
};
$showEditor = $storeId > 0 && $requestedStore === $storeId && $editorTargetExists;
$adding = str_starts_with($action, 'add-');
$deleting = str_starts_with($action, 'delete-');
$editingCategory = str_ends_with($action, '-category');
$name = $editingCategory ? ($category['name'] ?? '') : ($item['ItemName'] ?? '');
$price = $item['Price'] ?? '';
$description = $item['Description'] ?? '';
$currentImagePath = $item['ImageURL'] ?? '';
$currentImageUrl = menuImageUrl($currentImagePath);
$uploadPath = null;
$removeImage = false;
$error = '';

// GET requests can open forms. Only a valid POST can save or delete data.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // PHP discards both input arrays when a request exceeds its upload configuration.
    if (
        $showEditor && !$editingCategory && !$deleting && $_POST === [] && $_FILES === []
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > MENU_IMAGE_MAX_BYTES
    ) {
        http_response_code(413);
        $error = 'Choose a photo that is 5 MB or smaller.';
    } elseif (!hash_equals($token, (string) filter_input(INPUT_POST, 'token'))) {
        http_response_code(403);
        $error = 'This form expired. Reopen the editor and try again.';
    } elseif (!$showEditor) {
        http_response_code(404);
        $error = 'This menu entry is no longer available for the selected store.';
    } elseif (!$deleting) {
        $name = trim((string) filter_input(INPUT_POST, 'name'));
        $nameLimit = $editingCategory ? 100 : 150;
        if ($name === '' || mb_strlen($name, 'UTF-8') > $nameLimit) {
            $error = 'Enter a name of up to ' . $nameLimit . ' characters.';
        }

        if (!$editingCategory) {
            // Validate the decimal string before sending it to the database's DECIMAL column.
            $price = trim((string) filter_input(INPUT_POST, 'price'));
            $description = trim((string) filter_input(INPUT_POST, 'description'));
            $removeImage = filter_input(INPUT_POST, 'remove_image') === '1';
            if ($error === '' && !preg_match('~\A(?:[0-9]{1,8}(?:\.[0-9]{1,2})?|\.[0-9]{1,2})\z~', $price)) {
                $error = 'Enter a price from $0 to $99,999,999.99 using up to two decimal places.';
            } elseif (
                $error === '' && mb_strlen($description, 'UTF-8') > 1000
                && $description !== ($item['Description'] ?? '')
            ) {
                $error = 'Keep the description to 1,000 characters or fewer.';
            }

            if ($error === '') {
                try {
                    // PHP stores uploaded files in a temporary location described by $_FILES.
                    $uploadPath = saveMenuImage($_FILES['image'] ?? []);
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                } catch (RuntimeException $exception) {
                    error_log($exception->getMessage());
                    http_response_code(500);
                    $error = 'The photo could not be saved. Please try again.';
                }
            }
        }
    }

    if ($error === '') {
        $description = $description === '' ? null : $description;
        // Each action pairs a prepared query with the argument types, values, and success message.
        // The ownership conditions also apply at write time.
        [$sql, $types, $params, $message] = match ($action) {
            'add-category' => [
                'INSERT INTO categories (StoreID, CategoryName)
                 SELECT StoreID, ? FROM shops WHERE StoreID = ? AND OwnerID = ?',
                'sii',
                [$name, $storeId, $userId],
                'Category added.',
            ],
            'edit-category' => [
                'UPDATE categories c JOIN shops s ON s.StoreID = c.StoreID
                 SET c.CategoryName = ? WHERE c.CategoryID = ? AND s.StoreID = ? AND s.OwnerID = ?',
                'siii',
                [$name, $categoryId, $storeId, $userId],
                'Category saved.',
            ],
            'delete-category' => [
                'DELETE c FROM categories c JOIN shops s ON s.StoreID = c.StoreID
                 WHERE c.CategoryID = ? AND s.StoreID = ? AND s.OwnerID = ?',
                'iii',
                [$categoryId, $storeId, $userId],
                'Category deleted.',
            ],
            'add-item' => [
                'INSERT INTO menu_items (CategoryID, ItemName, Description, Price, ImageURL)
                 SELECT c.CategoryID, ?, ?, ?, ? FROM categories c JOIN shops s ON s.StoreID = c.StoreID
                 WHERE c.CategoryID = ? AND s.StoreID = ? AND s.OwnerID = ?',
                'ssssiii',
                [$name, $description, $price, $uploadPath, $categoryId, $storeId, $userId],
                'Item added.',
            ],
            // A new upload takes priority. Without one, keep the photo unless removal was checked.
            'edit-item' => [
                'UPDATE menu_items i JOIN categories c ON c.CategoryID = i.CategoryID JOIN shops s ON s.StoreID = c.StoreID
                 SET i.ItemName = ?, i.Description = ?, i.Price = ?, i.ImageURL = COALESCE(?, IF(?, NULL, i.ImageURL))
                 WHERE i.ItemID = ? AND c.CategoryID = ? AND s.StoreID = ? AND s.OwnerID = ?',
                'ssssiiiii',
                [$name, $description, $price, $uploadPath, $removeImage, $itemId, $categoryId, $storeId, $userId],
                'Item saved.',
            ],
            'delete-item' => [
                'DELETE i FROM menu_items i JOIN categories c ON c.CategoryID = i.CategoryID
                 JOIN shops s ON s.StoreID = c.StoreID
                 WHERE i.ItemID = ? AND c.CategoryID = ? AND s.StoreID = ? AND s.OwnerID = ?',
                'iiii',
                [$itemId, $categoryId, $storeId, $userId],
                'Item deleted.',
            ],
        };

        try {
            $conn->begin_transaction();
            $oldImages = [];
            if ($deleting || ($action === 'edit-item' && ($uploadPath !== null || $removeImage))) {
                // Read the current photos under lock so concurrent edits clean up the right files.
                $cleanupItemId = $action === 'delete-category' ? 0 : $itemId;
                $stmt = $conn->prepare('SELECT i.ImageURL FROM menu_items i JOIN categories c ON c.CategoryID = i.CategoryID
                                        JOIN shops s ON s.StoreID = c.StoreID
                                        WHERE c.CategoryID = ? AND s.StoreID = ? AND s.OwnerID = ?
                                        AND (? = 0 OR i.ItemID = ?) FOR UPDATE');
                $stmt->bind_param('iiiii', $categoryId, $storeId, $userId, $cleanupItemId, $cleanupItemId);
                $stmt->execute();
                $oldImages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            }

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            if (($adding || $uploadPath !== null) && $stmt->affected_rows === 0) {
                $conn->rollback();
                http_response_code(404);
                $error = 'This menu entry is no longer available for the selected store.';
            } else {
                // The new database state must be saved before removing any previously used photos.
                $conn->commit();
                foreach ($oldImages as $oldImage) {
                    removeMenuImage($oldImage['ImageURL']);
                }
                $_SESSION['items_notice'] = ['store' => $storeId, 'message' => $message];
                // Redirect to a GET so a refresh cannot repeat the submitted change.
                header('Location: ' . $storeUrl . '#menu-notice', true, 303);
                exit;
            }
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            error_log($exception->getMessage());
            http_response_code(500);
            $error = 'The menu change could not be saved. Please try again.';
        }
        // If the write failed, the database never started using the new upload.
        removeMenuImage($uploadPath);
    } elseif (http_response_code() === 200) {
        http_response_code(422);
    }
} elseif ($action !== '' && !$showEditor) {
    http_response_code(404);
    $error = 'This menu entry is no longer available for the selected store.';
}
