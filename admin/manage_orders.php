<?php
require_once __DIR__ . '/admin_header.php';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = $_POST['status'] ?? 'pending';
    $allowed = ['pending', 'confirmed', 'delivered', 'cancelled'];

    if (!in_array($new_status, $allowed, true)) {
        $error = "Invalid status value.";
    } else {
        try {
            $pdo->beginTransaction();

            $oStmt = $pdo->prepare("SELECT status FROM orders WHERE order_id = ? FOR UPDATE");
            $oStmt->execute([$order_id]);
            $current_status = $oStmt->fetchColumn();

            if (!$current_status) {
                throw new Exception("Order not found.");
            }

            // Deduct stock once when moving from 'pending' to 'confirmed' or 'delivered'
            $was_deducted = in_array($current_status, ['confirmed', 'delivered'], true);
            $will_deduct = in_array($new_status, ['confirmed', 'delivered'], true);

            if (!$was_deducted && $will_deduct) {
                $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                $itemsStmt->execute([$order_id]);
                $oItems = $itemsStmt->fetchAll();

                foreach ($oItems as $item) {
                    $pStmt = $pdo->prepare("SELECT name, stock_qty FROM products WHERE product_id = ? FOR UPDATE");
                    $pStmt->execute([(int)$item['product_id']]);
                    $prod = $pStmt->fetch();

                    if (!$prod || (int)$prod['stock_qty'] < (int)$item['quantity']) {
                        throw new Exception("Insufficient stock for " . ($prod['name'] ?? 'product') . " to confirm order #" . $order_id);
                    }

                    $deduct = $pdo->prepare("UPDATE products SET stock_qty = stock_qty - ? WHERE product_id = ?");
                    $deduct->execute([(int)$item['quantity'], (int)$item['product_id']]);
                }
            }

            $upd = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
            $upd->execute([$new_status, $order_id]);

            $pdo->commit();
            $msg = "Order #$order_id updated to '$new_status'" . (!$was_deducted && $will_deduct ? " and product stock deducted." : ".");
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$orders = $pdo->query("
    SELECT o.*, u.name AS customer_name, u.email, a.city, a.full_address
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    JOIN addresses a ON o.address_id = a.address_id
    ORDER BY o.order_date DESC
")->fetchAll();
?>

<style>
    .ord-adm-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    .ord-adm-card {
        border: 1px solid var(--adm-border) !important;
        border-radius: 18px !important;
        box-shadow: var(--adm-shadow) !important;
        overflow: hidden;
    }
    .ord-adm-table,
    html[data-theme="light"] .ord-adm-table,
    html[data-theme="dark"] .ord-adm-table {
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
    .ord-adm-table thead th,
    html[data-theme="dark"] .ord-adm-table thead th {
        background-color: var(--adm-bg-surface-alt) !important;
        color: var(--adm-text-primary) !important;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .ord-adm-table tbody td,
    html[data-theme="dark"] .ord-adm-table tbody td {
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .ord-adm-table tbody tr:hover td,
    html[data-theme="dark"] .ord-adm-table tbody tr:hover td {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-text-primary) !important;
    }
    .ord-total-txt {
        color: var(--adm-accent) !important;
        font-weight: 700;
    }
    .ord-status-pill {
        display: inline-block;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        margin-bottom: 5px;
        border: 1px solid var(--adm-border);
    }
    .ord-st-pending {
        background-color: var(--adm-spice-soft);
        color: var(--adm-spice) !important;
    }
    .ord-st-confirmed,
    .ord-st-delivered {
        background-color: var(--adm-accent-soft);
        color: var(--adm-accent) !important;
    }
    .ord-st-cancelled {
        background-color: rgba(220, 38, 38, 0.14);
        color: #f87171 !important;
    }
    html[data-theme="light"] .ord-st-cancelled {
        color: #dc2626 !important;
    }
    .ord-save-btn {
        background-color: var(--adm-accent) !important;
        border-color: var(--adm-accent) !important;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 10px;
    }
    html[data-theme="dark"] .ord-save-btn {
        color: #052e16 !important;
    }
    .ord-save-btn:hover {
        background-color: var(--adm-accent-hover) !important;
        border-color: var(--adm-accent-hover) !important;
    }
</style>

<div class="ord-adm-header">
    <div>
        <h2 class="fw-bold mb-1">Manage Customer Orders</h2>
        <p class="text-muted small mb-0">Review customer orders and update status; confirming or delivering automatically deducts stock.</p>
    </div>
    <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-accent-soft); color: var(--adm-accent); border: 1px solid var(--adm-border);">
        <?= count($orders) ?> Orders
    </span>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card ord-adm-card">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle ord-adm-table mb-0">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Address</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Status &amp; Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <?php $stVal = strtolower((string)($o['status'] ?? 'pending')); ?>
                        <tr>
                            <td class="fw-bold">#<?= (int)$o['order_id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars((string)$o['customer_name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars((string)$o['email']) ?></small>
                            </td>
                            <td>
                                <small><?= htmlspecialchars((string)$o['full_address']) ?>, <?= htmlspecialchars((string)$o['city']) ?></small>
                            </td>
                            <td class="ord-total-txt">৳<?= number_format((float)$o['total_amount'], 2) ?></td>
                            <td><small class="text-muted"><?= htmlspecialchars((string)$o['order_date']) ?></small></td>
                            <td>
                                <div>
                                    <span class="ord-status-pill ord-st-<?= htmlspecialchars($stVal) ?>">
                                        <?= ucfirst(htmlspecialchars($stVal)) ?>
                                    </span>
                                </div>
                                <form method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                                    <select name="status" class="form-select form-select-sm rounded-3" style="width: 135px;">
                                        <?php foreach (['pending', 'confirmed', 'delivered', 'cancelled'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>>
                                                <?= ucfirst($st) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm ord-save-btn px-3">Save</button>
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