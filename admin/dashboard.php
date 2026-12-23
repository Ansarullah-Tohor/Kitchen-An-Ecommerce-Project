<?php
require_once __DIR__ . '/admin_header.php';

$total_recipes = (int)$pdo->query("SELECT COUNT(*) FROM recipes")->fetchColumn();
$total_products = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_orders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$low_stock = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock_qty <= 5")->fetchColumn();
$revenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
?>

<h2 class="fw-bold mb-4">Admin Dashboard</h2>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <small class="text-muted">Total Recipes</small>
                <h3 class="fw-bold mt-1"><?= $total_recipes ?></h3>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <small class="text-muted">Grocery Products</small>
                <h3 class="fw-bold mt-1"><?= $total_products ?></h3>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <small class="text-muted">Total Orders</small>
                <h3 class="fw-bold mt-1"><?= $total_orders ?></h3>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <small class="text-muted">Active Sales</small>
                <h3 class="fw-bold text-success mt-1">৳<?= number_format($revenue, 2) ?></h3>
            </div>
        </div>
    </div>
</div>

<?php if ($low_stock > 0): ?>
    <div class="alert alert-warning">
        <strong>Low Stock Alert:</strong> <?= $low_stock ?> product(s) have 5 or fewer units left.
        <a href="manage_stock.php" class="alert-link ms-1">Update Stock →</a>
    </div>
<?php endif; ?>

<div class="d-flex gap-3 flex-wrap">
    <a href="manage_products.php" class="btn btn-brand">Manage Products</a>
    <a href="manage_stock.php" class="btn btn-outline-dark">Update Stock</a>
    <a href="manage_orders.php" class="btn btn-outline-success">Manage Orders</a>
</div>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>