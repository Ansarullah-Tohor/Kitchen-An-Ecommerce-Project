<?php
require_once __DIR__ . '/includes/header.php';

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header('Location: /kitchen/auth.php?tab=login');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$orders = [];
$pageError = '';

try {
    $cols = [];
    $colStmt = $pdo->query("SHOW COLUMNS FROM orders");
    foreach ($colStmt->fetchAll() as $row) {
        if (!empty($row['Field'])) {
            $cols[] = (string)$row['Field'];
        }
    }

    if (empty($cols)) {
        $pageError = 'Orders table is not set up yet in the database.';
    } else {
        $idCol = in_array('order_id', $cols, true) ? 'order_id' : (in_array('id', $cols, true) ? 'id' : $cols[0]);
        $userCol = in_array('user_id', $cols, true) ? 'user_id' : (in_array('customer_id', $cols, true) ? 'customer_id' : null);

        $amountCol = null;
        foreach (['total_amount', 'total_price', 'total', 'grand_total', 'amount'] as $cand) {
            if (in_array($cand, $cols, true)) {
                $amountCol = $cand;
                break;
            }
        }

        $statusCol = in_array('status', $cols, true) ? 'status' : (in_array('order_status', $cols, true) ? 'order_status' : null);

        $dateCol = null;
        foreach (['created_at', 'order_date', 'date'] as $cand) {
            if (in_array($cand, $cols, true)) {
                $dateCol = $cand;
                break;
            }
        }

        $selectParts = ["{$idCol} AS oid"];
        $selectParts[] = $amountCol ? "{$amountCol} AS oamount" : "0 AS oamount";
        $selectParts[] = $statusCol ? "{$statusCol} AS ostatus" : "'Pending' AS ostatus";
        $selectParts[] = $dateCol ? "{$dateCol} AS odate" : "NULL AS odate";

        $sql = "SELECT " . implode(', ', $selectParts) . " FROM orders";
        $params = [];

        if ($userCol !== null) {
            $sql .= " WHERE {$userCol} = ?";
            $params[] = $userId;
        }

        $sql .= " ORDER BY {$idCol} DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    $pageError = 'Could not load orders: ' . $e->getMessage();
}
?>

<style>
    :root,
    html[data-theme="light"] {
        --ord-hero-bg: linear-gradient(135deg, #f2fbf5 0%, #ffffff 58%, #fff7ed 100%);
        --ord-surface: #ffffff;
        --ord-surface-alt: #f3f7f4;
        --ord-text: #0f172a;
        --ord-text-muted: #475569;
        --ord-border: #dce6dc;
    }

    html[data-theme="dark"] {
        --ord-hero-bg: linear-gradient(135deg, #10201a 0%, #131b2b 58%, #231811 100%);
        --ord-surface: #131b2b;
        --ord-surface-alt: #1b2538;
        --ord-text: #f8fafc;
        --ord-text-muted: #cbd5e1;
        --ord-border: #263349;
    }

    .orders-hero,
    html[data-theme="dark"] .orders-hero {
        border: 1px solid var(--ord-border) !important;
        border-radius: 22px;
        background: var(--ord-hero-bg) !important;
        color: var(--ord-text) !important;
    }

    .orders-card,
    html[data-theme="dark"] .orders-card {
        border: 1px solid var(--ord-border) !important;
        border-radius: 18px;
        background-color: var(--ord-surface) !important;
        color: var(--ord-text) !important;
    }

    .orders-hero .text-muted,
    .orders-card .text-muted,
    html[data-theme="dark"] .orders-hero .text-muted,
    html[data-theme="dark"] .orders-card .text-muted {
        color: var(--ord-text-muted) !important;
    }

    .orders-card .table,
    .orders-card .table > :not(caption) > * > *,
    html[data-theme="dark"] .orders-card .table,
    html[data-theme="dark"] .orders-card .table > :not(caption) > * > * {
        background-color: transparent !important;
        color: var(--ord-text) !important;
        border-color: var(--ord-border) !important;
    }

    .orders-hero .btn-brand,
    .orders-card .btn-brand,
    html[data-theme="light"] .orders-hero .btn-brand,
    html[data-theme="light"] .orders-card .btn-brand,
    html[data-theme="dark"] .orders-hero .btn-brand,
    html[data-theme="dark"] .orders-card .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .orders-hero .btn-brand:hover,
    .orders-hero .btn-brand:focus,
    .orders-card .btn-brand:hover,
    .orders-card .btn-brand:focus,
    html[data-theme="light"] .orders-hero .btn-brand:hover,
    html[data-theme="light"] .orders-card .btn-brand:hover,
    html[data-theme="dark"] .orders-hero .btn-brand:hover,
    html[data-theme="dark"] .orders-card .btn-brand:hover {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }
</style>

<section class="orders-hero p-4 p-md-5 shadow-sm mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-2">Order History</span>
            <h2 class="fw-bold mb-1">My Orders</h2>
            <p class="text-muted small mb-0">Track your grocery orders, statuses, and totals in one place.</p>
        </div>
        <a href="/kitchen/shop.php"
           class="btn btn-brand rounded-pill px-4 fw-bold"
           style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">
            Continue Shopping →
        </a>
    </div>
</section>

<?php if ($pageError !== ''): ?>
    <div class="alert alert-warning rounded-3 small py-2"><?= htmlspecialchars($pageError) ?></div>
<?php elseif (empty($orders)): ?>
    <div class="orders-card p-5 text-center shadow-sm">
        <div class="fs-2 mb-2">📦</div>
        <h5 class="fw-bold mb-1">No orders found yet</h5>
        <p class="text-muted small mb-3">Add items to your basket from the grocery shop and place your first order.</p>
        <a href="/kitchen/shop.php"
           class="btn btn-brand btn-sm rounded-pill px-4 fw-bold"
           style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">Browse Groceries</a>
    </div>
<?php else: ?>
    <div class="orders-card p-3 p-md-4 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td class="fw-bold">#<?= (int)($ord['oid'] ?? 0) ?></td>
                            <td class="text-muted small">
                                <?= !empty($ord['odate']) ? htmlspecialchars(date('M d, Y h:i A', strtotime((string)$ord['odate']))) : '—' ?>
                            </td>
                            <td>
                                <span class="badge bg-success-subtle rounded-pill px-3 py-1">
                                    <?= htmlspecialchars((string)($ord['ostatus'] ?? 'Pending')) ?>
                                </span>
                            </td>
                            <td class="text-end fw-bold text-success">
                                ৳<?= number_format((float)($ord['oamount'] ?? 0), 0) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>