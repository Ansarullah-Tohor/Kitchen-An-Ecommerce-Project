<?php
require_once __DIR__ . '/admin_header.php';
require_once __DIR__ . '/../includes/media_helper.php';

$msg = '';
$error = '';

$hasCategoryTypeCol = false;
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM `categories` LIKE 'type'");
    $hasCategoryTypeCol = (bool)$colStmt->fetch();
} catch (Throwable $e) {
    $hasCategoryTypeCol = false;
}

if ($hasCategoryTypeCol) {
    $prod_categories = $pdo->query("SELECT * FROM categories WHERE type = 'product' ORDER BY name ASC")->fetchAll();
    if (empty($prod_categories)) {
        $prod_categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
    }
} else {
    $prod_categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_product') {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $pack_size = trim($_POST['pack_size'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock_qty = (int)($_POST['stock_qty'] ?? 0);
        $description = trim($_POST['description'] ?? '');

        if ($category_id <= 0 || $name === '' || $pack_size === '' || $price <= 0) {
            $error = "Please fill all required fields properly.";
        } else {
            try {
                // Upload photo (returns null if no photo selected)
                $image_name = handle_image_upload(
                    $_FILES['product_image'] ?? [],
                    __DIR__ . '/../assets/images/products',
                    'prod'
                );

                $stmt = $pdo->prepare("
                    INSERT INTO products (category_id, name, pack_size, price, stock_qty, description, image)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$category_id, $name, $pack_size, $price, max(0, $stock_qty), $description, $image_name]);
                $msg = "New grocery product added!";
            } catch (Exception $e) {
                $error = "Error saving product: " . $e->getMessage();
            }
        }
    }

    if ($action === 'delete_product') {
        $pid = (int)($_POST['product_id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM products WHERE product_id = ?")->execute([$pid]);
            $msg = "Product deleted.";
        } catch (PDOException $e) {
            $error = "Cannot delete product because it is linked to existing recipes or orders.";
        }
    }
}

$products = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    ORDER BY p.product_id DESC
")->fetchAll();
?>

<style>
    .prod-adm-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    .prod-adm-card {
        border: 1px solid var(--adm-border) !important;
        border-radius: 18px !important;
        box-shadow: var(--adm-shadow) !important;
        overflow: hidden;
    }
    .prod-adm-table,
    html[data-theme="light"] .prod-adm-table,
    html[data-theme="dark"] .prod-adm-table {
        --bs-table-bg: var(--adm-bg-surface) !important;
        --bs-table-color: var(--adm-text-primary) !important;
        --bs-table-striped-bg: var(--adm-bg-surface-alt) !important;
        --bs-table-striped-color: var(--adm-text-primary) !important;
        --bs-table-hover-bg: var(--adm-accent-soft) !important;
        --bs-table-hover-color: var(--adm-text-primary) !important;
        --bs-table-border-color: var(--adm-border) !important;
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
    }
    .prod-adm-table thead th,
    html[data-theme="dark"] .prod-adm-table thead th {
        background-color: var(--adm-bg-surface-alt) !important;
        color: var(--adm-text-primary) !important;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .prod-adm-table tbody td,
    html[data-theme="dark"] .prod-adm-table tbody td {
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .prod-adm-table tbody tr:hover td,
    html[data-theme="dark"] .prod-adm-table tbody tr:hover td {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-text-primary) !important;
    }
    .prod-thumb-img {
        width: 58px;
        height: 44px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid var(--adm-border);
    }
    .prod-price-txt {
        color: var(--adm-accent) !important;
        font-weight: 700;
    }
    .prod-stock-ok {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-accent) !important;
        border: 1px solid var(--adm-border);
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .prod-stock-low {
        background-color: rgba(220, 38, 38, 0.14) !important;
        color: #f87171 !important;
        border: 1px solid rgba(220, 38, 38, 0.35);
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    html[data-theme="light"] .prod-stock-low {
        color: #dc2626 !important;
    }
    .prod-save-btn {
        background-color: var(--adm-accent) !important;
        border-color: var(--adm-accent) !important;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 12px;
        padding: 10px 16px;
    }
    html[data-theme="dark"] .prod-save-btn {
        color: #052e16 !important;
    }
    .prod-save-btn:hover {
        background-color: var(--adm-accent-hover) !important;
        border-color: var(--adm-accent-hover) !important;
    }
</style>

<div class="prod-adm-header">
    <div>
        <h2 class="fw-bold mb-1">Manage Grocery Products</h2>
        <p class="text-muted small mb-0">Add pantry staples, set pack sizes and unit prices, and monitor stock levels.</p>
    </div>
    <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-accent-soft); color: var(--adm-accent); border: 1px solid var(--adm-border);">
        <?= count($products) ?> Products
    </span>
</div>

<?php if ($msg !== ''): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card prod-adm-card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add New Product</h5>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_product">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Category</label>
                        <select name="category_id" class="form-select rounded-3" required>
                            <?php foreach ($prod_categories as $c): ?>
                                <option value="<?= (int)$c['category_id'] ?>"><?= htmlspecialchars((string)$c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Product Name</label>
                        <input type="text" name="name" class="form-control rounded-3" required placeholder="e.g., Fresh Coriander">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Pack Size</label>
                        <input type="text" name="pack_size" class="form-control rounded-3" required placeholder="e.g., 250 g Pack">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Price (৳)</label>
                            <input type="number" step="0.01" name="price" class="form-control rounded-3" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Initial Stock Qty</label>
                            <input type="number" name="stock_qty" class="form-control rounded-3" value="10" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Description</label>
                        <textarea name="description" rows="2" class="form-control rounded-3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Product Photo (JPG, PNG, WEBP — max 3MB)</label>
                        <input type="file" name="product_image" class="form-control rounded-3" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <button type="submit" class="btn prod-save-btn w-100">Save Product</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card prod-adm-card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">All Products (<?= count($products) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle prod-adm-table mb-0">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Pack</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                                <?php $stockVal = (int)($p['stock_qty'] ?? 0); ?>
                                <tr>
                                    <td style="width: 70px;">
                                        <img src="<?= htmlspecialchars(get_product_image_url($p['image'] ?? null)) ?>"
                                             alt="<?= htmlspecialchars((string)$p['name']) ?>"
                                             class="prod-thumb-img">
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars((string)$p['name']) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars((string)$p['category_name']) ?></td>
                                    <td><?= htmlspecialchars((string)$p['pack_size']) ?></td>
                                    <td class="prod-price-txt">৳<?= number_format((float)$p['price'], 2) ?></td>
                                    <td>
                                        <span class="badge <?= $stockVal <= 5 ? 'prod-stock-low' : 'prod-stock-ok' ?>">
                                            <?= $stockVal ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Delete this product?');">
                                            <input type="hidden" name="action" value="delete_product">
                                            <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>