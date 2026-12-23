<?php
require_once __DIR__ . '/admin_header.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_stock') {
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = max(0, (int)($_POST['stock_qty'] ?? 0));

    $pdo->prepare("UPDATE products SET stock_qty = ? WHERE product_id = ?")->execute([$qty, $pid]);
    $msg = "Stock quantity updated!";
}

$products = $pdo->query("SELECT * FROM products ORDER BY stock_qty ASC, name ASC")->fetchAll();
$lowStockCount = 0;
foreach ($products as $prRow) {
    if ((int)($prRow['stock_qty'] ?? 0) <= 5) {
        $lowStockCount++;
    }
}
?>

<style>
    .stk-adm-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    .stk-adm-card {
        border: 1px solid var(--adm-border) !important;
        border-radius: 18px !important;
        box-shadow: var(--adm-shadow) !important;
        overflow: hidden;
    }
    .stk-adm-table,
    html[data-theme="light"] .stk-adm-table,
    html[data-theme="dark"] .stk-adm-table {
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
    .stk-adm-table thead th,
    html[data-theme="dark"] .stk-adm-table thead th {
        background-color: var(--adm-bg-surface-alt) !important;
        color: var(--adm-text-primary) !important;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .stk-adm-table tbody td,
    html[data-theme="dark"] .stk-adm-table tbody td {
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .stk-adm-table tbody tr:hover td,
    html[data-theme="dark"] .stk-adm-table tbody tr:hover td {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-text-primary) !important;
    }
    .stk-price-txt {
        color: var(--adm-accent) !important;
        font-weight: 700;
    }
    .stk-badge-ok {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-accent) !important;
        border: 1px solid var(--adm-border);
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .stk-badge-low {
        background-color: rgba(220, 38, 38, 0.14) !important;
        color: #f87171 !important;
        border: 1px solid rgba(220, 38, 38, 0.35);
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    html[data-theme="light"] .stk-badge-low {
        color: #dc2626 !important;
    }
    .stk-update-btn {
        background-color: var(--adm-accent) !important;
        border-color: var(--adm-accent) !important;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 10px;
    }
    html[data-theme="dark"] .stk-update-btn {
        color: #052e16 !important;
    }
    .stk-update-btn:hover {
        background-color: var(--adm-accent-hover) !important;
        border-color: var(--adm-accent-hover) !important;
    }
</style>

<div class="stk-adm-header">
    <div>
        <h2 class="fw-bold mb-1">Manage Inventory Stock</h2>
        <p class="text-muted small mb-0">Lowest stock items appear first so you can quickly restock fast-moving groceries.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-spice-soft); color: var(--adm-spice); border: 1px solid var(--adm-border);">
            <?= $lowStockCount ?> Low Stock (&le; 5)
        </span>
        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-accent-soft); color: var(--adm-accent); border: 1px solid var(--adm-border);">
            <?= count($products) ?> Items
        </span>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card stk-adm-card">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle stk-adm-table mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Pack Size</th>
                        <th>Price</th>
                        <th>Current Stock</th>
                        <th style="width: 220px;">Update Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <?php $stockVal = (int)($p['stock_qty'] ?? 0); ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars((string)$p['name']) ?></td>
                            <td class="text-muted"><?= htmlspecialchars((string)$p['pack_size']) ?></td>
                            <td class="stk-price-txt">৳<?= number_format((float)$p['price'], 2) ?></td>
                            <td>
                                <span class="badge <?= $stockVal <= 5 ? 'stk-badge-low' : 'stk-badge-ok' ?>">
                                    <?= $stockVal ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="action" value="update_stock">
                                    <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                    <input type="number" name="stock_qty" value="<?= $stockVal ?>" min="0"
                                           class="form-control form-control-sm rounded-3" style="width: 92px;">
                                    <button type="submit" class="btn btn-sm stk-update-btn px-3">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>