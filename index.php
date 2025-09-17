<?php

session_start();

// Categories for the dropdown
$CATEGORIES = ['Electronics', 'Clothing', 'Books', 'Home', 'Toys'];

// Sample products on first run
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            'id'          => 1,
            'name'        => 'Smartphone X',
            'description' => '5.8" display, 128GB storage, great camera, indestructible.',
            'price'       => 699.99,
            'category'    => 'Electronics',
            'image_url'   => 'https://i.imgur.com/DwOhylb.jpeg'
        ],
        [
            'id'          => 2,
            'name'        => 'Comfy Hoodie',
            'description' => 'Warm and soft hoodie for all seasons.',
            'price'       => 39.95,
            'category'    => 'Clothing',
            'image_url'   => 'https://i.pinimg.com/originals/8e/ff/10/8eff108d7e1df8fcf75684c38db4cc2c.jpg'
        ],
        [
            'id'          => 3,
            'name'        => 'Glorious Wireless Mouse 503',
            'description' => 'Wireless, RGB, 1ms, up to one week battery life.',
            'price'       => 120.00,
            'category'    => 'Electronics',
            'image_url'   => 'https://files.pccasegear.com/UserFiles/GO-MS-OW-MW-glorious-model-o-wireless-gaming-mouse-matte-white-product3.jpg'
        ],
    ];
}

$products = &$_SESSION['products'];

// Flash message (success / danger), will be cleared after read
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Helpers
function h(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function findProductIndexById(array $products, int $id): int {
    foreach ($products as $i => $p) {
        if ((int)$p['id'] === $id) return $i;
    }
    return -1;
}

function nextProductId(array $products): int {
    $max = 0;
    foreach ($products as $p) { if ((int)$p['id'] > $max) $max = (int)$p['id']; }
    return $max + 1;
}

function isValidUrl(string $url): bool {
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $scheme = parse_url($url, PHP_URL_SCHEME);
    return in_array($scheme, ['http','https'], true);
}
function ulen(string $s): int {
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

// Determine editing state
$errors = [];
$submittedData = [];
$isEditing = false;
$editId = null;
$productToEdit = null;

// If arriving via GET edit_id, or after a failed POST with an id, set edit context
if (isset($_GET['edit_id']) && ctype_digit($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save' && isset($_POST['id']) && $_POST['id'] !== '') {
    // keep editing state on failed validation
    $editId = (int)$_POST['id'];
}
if ($editId !== null) {
    $idx = findProductIndexById($products, $editId);
    if ($idx >= 0) {
        $productToEdit = $products[$idx];
        $isEditing = true;
    } else {
        // Invalid edit_id requested
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Product not found for editing.'];
        header('Location: index.php');
        exit;
    }
}

// Handle POST (Add/Update/Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---- DELETE ----
    if ($action === 'delete') {
        $id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : null;
        if ($id === null) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid delete request.'];
        } else {
            $idx = findProductIndexById($products, $id);
            if ($idx >= 0) {
                array_splice($products, $idx, 1);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Product deleted successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Product not found.'];
            }
        }
        header('Location: index.php');
        exit;
    }

    // ---- SAVE (Add or Update) ----
    if ($action === 'save') {
        $name        = trim($_POST['name']        ?? '');
        $description = trim($_POST['description'] ?? '');
        $priceRaw    = trim($_POST['price']       ?? '');
        $category    = trim($_POST['category']    ?? '');
        $image_url   = trim($_POST['image_url']   ?? '');

        // Preserve submitted data in case of an error
        $submittedData = [
            'name'        => $name,
            'description' => $description,
            'price'       => $priceRaw,
            'category'    => $category,
            'image_url'   => $image_url,
        ];

        // Validation
        if ($name === '' || ulen($name) < 2) {
            $errors['name'] = 'Name is required (min 2 characters).';
        }
        if ($description === '' || ulen($description) < 2) {
            $errors['description'] = 'Description is required (min 2 characters).';
        }
        if ($priceRaw === '' || !is_numeric($priceRaw)) {
            $errors['price'] = 'Price must be a number.';
        } else {
            $priceVal = (float)$priceRaw;
            if ($priceVal < 0) {
                $errors['price'] = 'Price cannot be negative.';
            }
        }
        if ($category === '' || !in_array($category, $CATEGORIES, true)) {
            $errors['category'] = 'Please choose a valid category.';
        }
        if ($image_url !== '' && !isValidUrl($image_url)) {
            $errors['image_url'] = 'Please enter a valid http(s) image URL.';
        }

        // Process if valid
        if (empty($errors)) {
            $priceVal = (float)$priceRaw;
            if (isset($_POST['id']) && $_POST['id'] !== '') {
                // Update existing
                $id = (int)$_POST['id'];
                $idx = findProductIndexById($products, $id);
                if ($idx >= 0) {
                    $products[$idx]['name']        = $name;
                    $products[$idx]['description'] = $description;
                    $products[$idx]['price']       = $priceVal;
                    $products[$idx]['category']    = $category;
                    $products[$idx]['image_url']   = $image_url;
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Product updated successfully.'];
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Product not found for update.'];
                }
            } else {
                // Add new
                $newId = nextProductId($products);
                $products[] = [
                    'id'          => $newId,
                    'name'        => $name,
                    'description' => $description,
                    'price'       => $priceVal,
                    'category'    => $category,
                    'image_url'   => $image_url,
                ];
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Product added successfully.'];
            }

            // Clear form data
            header('Location: index.php');
            exit;
        }
        // If NOT valid, alerts will be rendered with $submittedData + $errors
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>PHP Arrays & Forms - Product Manager</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <!-- Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container my-4">
    <div class="row g-4">
        <div class="col-12">
            <h1 class="mb-0">Product Manager</h1>
        </div>

        <!-- Global Alerts -->
        <div class="col-12">
            <?php if ($flash): ?>
                <div class="alert alert-<?=h($flash['type'])?> alert-dismissible fade show" role="alert">
                    <?=h($flash['message'])?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    Please fix the errors below and resubmit the form.
                </div>
            <?php endif; ?>
        </div>

        <!-- Product Table -->
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <strong>Products</strong>
                    <span class="text-muted small"><?=count($products)?> total</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0 align-middle">
                            <thead class="table-light">
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Img</th>
                                <th scope="col">Name</th>
                                <th scope="col">Description</th>
                                <th scope="col" class="text-end">Price</th>
                                <th scope="col">Category</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($products)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">No products yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($products as $p): ?>
                                    <tr>
                                        <td class="text-center"><?= (int)$p['id'] ?></td>
                                        <td>
                                            <?php if (!empty($p['image_url'])): ?>
                                                <img
                                                    style="width: 128px; height: 128px; object-fit: cover; border-radius: 8px;"
                                                    src="<?=h($p['image_url'])?>"
                                                    alt="<?=h($p['name'])?>">
                                            <?php else: ?>
                                                <span class="badge text-bg-secondary">No image</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= h($p['name']) ?></td>
                                        <td><?= h($p['description']) ?></td>
                                        <td class="text-end">$<?= number_format((float)$p['price'], 2) ?></td>
                                        <td><?= h($p['category']) ?></td>
                                        <td class="text-end" style="min-width: 120px;">
                                            <!-- Edit button sets parameter edit_id -->
                                            <a href="?edit_id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                            <!-- Delete button opens modal -->
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteModal-<?= (int)$p['id'] ?>">
                                                Delete
                                            </button>

                                            <!-- Modal -->
                                            <div class="modal fade" id="deleteModal-<?= (int)$p['id'] ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Delete Product</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            Are you sure you want to delete "<strong><?= h($p['name']) ?></strong>" (ID <?= (int)$p['id'] ?>)?
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <form method="post" class="d-inline">
                                                                <input type="hidden" name="action" value="delete">
                                                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                                                <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add / Edit Form -->
        <div class="col-12 col-lg-4">
            <?php
            // Decide what to show in the form fields:
            // Priority: submittedData (if validation errors) -> productToEdit (if editing) -> defaults.
            $formData = [
                'name'        => $submittedData['name']        ?? ($productToEdit['name']        ?? ''),
                'description' => $submittedData['description'] ?? ($productToEdit['description'] ?? ''),
                'price'       => $submittedData['price']       ?? (isset($productToEdit['price']) ? (string)$productToEdit['price'] : ''),
                'category'    => $submittedData['category']    ?? ($productToEdit['category']    ?? ''),
                'image_url'   => $submittedData['image_url']   ?? ($productToEdit['image_url']   ?? ''),
            ];
            ?>
            <div class="card shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <strong><?= $isEditing ? 'Edit Product' : 'Add Product' ?></strong>
                    <?php if ($isEditing): ?>
                        <a href="index.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <form method="post" novalidate>
                        <input type="hidden" name="action" value="save">
                        <?php if ($isEditing): ?>
                            <input type="hidden" name="id" value="<?= (int)$productToEdit['id'] ?>">
                        <?php endif; ?>

                        <!-- Name -->
                        <div class="mb-3">
                            <label for="name" class="form-label">Name *</label>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                   value="<?= h($formData['name']) ?>"
                                   placeholder="Wireless Mouse">
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= h($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea id="description"
                                      name="description"
                                      rows="3"
                                      class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                      placeholder="Short details about the product"><?= h($formData['description']) ?></textarea>
                            <?php if (isset($errors['description'])): ?>
                                <div class="invalid-feedback"><?= h($errors['description']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Price -->
                        <div class="mb-3">
                            <label for="price" class="form-label">Price (USD) *</label>
                            <input type="number"
                                   step="0.01"
                                   id="price"
                                   name="price"
                                   class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                   value="<?= h($formData['price']) ?>"
                                   placeholder="49.99">
                            <?php if (isset($errors['price'])): ?>
                                <div class="invalid-feedback"><?= h($errors['price']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Category -->
                        <div class="mb-3">
                            <label for="category" class="form-label">Category *</label>
                            <select id="category"
                                    name="category"
                                    class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>">
                                <option value="">-- Select a category --</option>
                                <?php foreach ($CATEGORIES as $cat): ?>
                                    <option value="<?= h($cat) ?>"
                                        <?= ($formData['category'] === $cat) ? 'selected' : '' ?>>
                                        <?= h($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category'])): ?>
                                <div class="invalid-feedback"><?= h($errors['category']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Image URL -->
                        <div class="mb-3">
                            <label for="image_url" class="form-label">Image URL</label>
                            <input type="url"
                                   id="image_url"
                                   name="image_url"
                                   class="form-control <?= isset($errors['image_url']) ? 'is-invalid' : '' ?>"
                                   value="<?= h($formData['image_url']) ?>"
                                   placeholder="https://example.com/image.jpg">
                            <?php if (isset($errors['image_url'])): ?>
                                <div class="invalid-feedback"><?= h($errors['image_url']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success">
                                <?= $isEditing ? 'Update Product' : 'Add Product' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <p class="text-muted small mt-2">Fields marked * are required.</p>
        </div>
    </div>
</div>

<!-- Bootstrap JS (for modals, alerts, etc.) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
