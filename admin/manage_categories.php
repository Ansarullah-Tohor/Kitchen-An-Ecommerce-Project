<?php
require_once __DIR__ . '/admin_header.php';

$msg = '';
$error = '';

$hasTypeCol = false;
$hasRegionCol = false;
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM `categories`");
    foreach ($colStmt->fetchAll() as $colRow) {
        $field = strtolower((string)($colRow['Field'] ?? ''));
        if ($field === 'type') {
            $hasTypeCol = true;
        }
        if ($field === 'region_tag') {
            $hasRegionCol = true;
        }
    }
} catch (Throwable $e) {
    $hasTypeCol = false;
    $hasRegionCol = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'recipe';
        $region_tag = trim($_POST['region_tag'] ?? '');
        $region_val = ($type === 'recipe' && $region_tag !== '') ? $region_tag : null;

        if ($name === '' || !in_array($type, ['recipe', 'product'], true)) {
            $error = "Please provide a valid category name and type.";
        } else {
            if ($hasTypeCol && $hasRegionCol) {
                $stmt = $pdo->prepare("INSERT INTO categories (name, type, region_tag) VALUES (?, ?, ?)");
                $stmt->execute([$name, $type, $region_val]);
            } elseif ($hasTypeCol) {
                $stmt = $pdo->prepare("INSERT INTO categories (name, type) VALUES (?, ?)");
                $stmt->execute([$name, $type]);
            } elseif ($hasRegionCol) {
                $stmt = $pdo->prepare("INSERT INTO categories (name, region_tag) VALUES (?, ?)");
                $stmt->execute([$name, $region_val]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$name]);
            }
            $msg = "Category added successfully!";
        }
    }

    if ($action === 'delete_category') {
        $cid = (int)($_POST['category_id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM categories WHERE category_id = ?")->execute([$cid]);
            $msg = "Category deleted.";
        } catch (PDOException $e) {
            $error = "Cannot delete category because recipes or products are linked to it.";
        }
    }
}

$orderBySql = $hasTypeCol ? "ORDER BY type ASC, name ASC" : "ORDER BY name ASC";
$categories = $pdo->query("SELECT * FROM categories {$orderBySql}")->fetchAll();
?>

<style>
    .cat-adm-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    .cat-adm-card {
        border: 1px solid var(--adm-border) !important;
        border-radius: 18px !important;
        box-shadow: var(--adm-shadow) !important;
        overflow: hidden;
    }
    .cat-adm-table,
    html[data-theme="light"] .cat-adm-table,
    html[data-theme="dark"] .cat-adm-table {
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
    .cat-adm-table thead th,
    html[data-theme="dark"] .cat-adm-table thead th {
        background-color: var(--adm-bg-surface-alt) !important;
        color: var(--adm-text-primary) !important;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .cat-adm-table tbody td,
    html[data-theme="dark"] .cat-adm-table tbody td {
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .cat-adm-table tbody tr:hover td,
    html[data-theme="dark"] .cat-adm-table tbody tr:hover td {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-text-primary) !important;
    }
    .cat-type-recipe {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-accent) !important;
        border: 1px solid var(--adm-border);
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .cat-type-product {
        background-color: var(--adm-spice-soft) !important;
        color: var(--adm-spice) !important;
        border: 1px solid var(--adm-border);
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .cat-region-chip {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        background-color: var(--adm-bg-surface-alt);
        color: var(--adm-text-primary) !important;
        border: 1px solid var(--adm-border);
    }
    .cat-save-btn {
        background-color: var(--adm-accent) !important;
        border-color: var(--adm-accent) !important;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 12px;
        padding: 10px 16px;
    }
    html[data-theme="dark"] .cat-save-btn {
        color: #052e16 !important;
    }
    .cat-save-btn:hover {
        background-color: var(--adm-accent-hover) !important;
        border-color: var(--adm-accent-hover) !important;
    }
</style>

<div class="cat-adm-header">
    <div>
        <h2 class="fw-bold mb-1">Manage Categories</h2>
        <p class="text-muted small mb-0">Organize recipe collections, regional tags, and grocery shop categories.</p>
    </div>
    <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-accent-soft); color: var(--adm-accent); border: 1px solid var(--adm-border);">
        <?= count($categories) ?> Categories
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
        <div class="card cat-adm-card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add Category</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="add_category">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Category Name</label>
                        <input type="text" name="name" class="form-control rounded-3" required placeholder="e.g., Khulna Chuijhal Dishes">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Type</label>
                        <select name="type" class="form-select rounded-3" required>
                            <option value="recipe">Recipe</option>
                            <option value="product">Grocery Product</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Region Tag (Optional for Recipes)</label>
                        <input type="text" name="region_tag" class="form-control rounded-3" placeholder="e.g., Khulna, Rajshahi, Sylhet">
                    </div>
                    <button type="submit" class="btn cat-save-btn w-100">Save Category</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card cat-adm-card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">All Categories (<?= count($categories) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle cat-adm-table mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Region</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $c): ?>
                                <?php $cType = strtolower((string)($c['type'] ?? 'recipe')); ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars((string)$c['name']) ?></td>
                                    <td>
                                        <span class="badge <?= $cType === 'product' ? 'cat-type-product' : 'cat-type-recipe' ?>">
                                            <?= ucfirst(htmlspecialchars($cType)) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($c['region_tag'])): ?>
                                            <span class="cat-region-chip"><?= htmlspecialchars((string)$c['region_tag']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Delete this category?');">
                                            <input type="hidden" name="action" value="delete_category">
                                            <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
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