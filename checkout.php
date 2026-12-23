<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header('Location: /kitchen/auth.php?tab=login');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pageError = '';

function kitchen_checkout_cols(PDO $pdo, string $tableName): array
{
    $cols = [];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$tableName}`");
        foreach ($stmt->fetchAll() as $row) {
            if (!empty($row['Field'])) {
                $cols[] = (string)$row['Field'];
            }
        }
    } catch (Throwable $e) {
        // Ignore missing table
    }
    return $cols;
}

$cartCols = kitchen_checkout_cols($pdo, 'cart');
$ciCols   = kitchen_checkout_cols($pdo, 'cart_items');
$pCols    = kitchen_checkout_cols($pdo, 'products');

$cartIdCol = in_array('cart_id', $cartCols, true) ? 'cart_id' : (in_array('id', $cartCols, true) ? 'id' : 'cart_id');
$ciIdCol   = in_array('cart_item_id', $ciCols, true) ? 'cart_item_id' : (in_array('id', $ciCols, true) ? 'id' : 'cart_item_id');
$ciCartCol = in_array('cart_id', $ciCols, true) ? 'cart_id' : null;
$ciProdCol = in_array('product_id', $ciCols, true) ? 'product_id' : null;
$ciQtyCol  = in_array('quantity', $ciCols, true) ? 'quantity' : (in_array('qty', $ciCols, true) ? 'qty' : null);

$pIdCol    = in_array('product_id', $pCols, true) ? 'product_id' : (in_array('id', $pCols, true) ? 'id' : 'product_id');
$pNameCol  = in_array('name', $pCols, true) ? 'name' : (in_array('title', $pCols, true) ? 'title' : 'name');
$pPriceCol = in_array('price', $pCols, true) ? 'price' : (in_array('unit_price', $pCols, true) ? 'unit_price' : '0');

$userCartId = 0;
if (!empty($cartCols) && in_array('user_id', $cartCols, true)) {
    try {
        $cStmt = $pdo->prepare("SELECT {$cartIdCol} FROM cart WHERE user_id = ? LIMIT 1");
        $cStmt->execute([$userId]);
        $userCartId = (int)$cStmt->fetchColumn();
    } catch (Throwable $e) {
        $userCartId = 0;
    }
}

$cartItems = [];
$subtotal = 0.0;
$totalUnits = 0;

if ($userCartId > 0 && $ciCartCol && $ciProdCol && $ciQtyCol && !empty($pCols)) {
    $priceSelect = in_array($pPriceCol, ['price', 'unit_price'], true) ? "p.{$pPriceCol} AS unit_price" : "0 AS unit_price";
    $sql = "
        SELECT ci.{$ciIdCol} AS item_id,
               ci.{$ciProdCol} AS product_id,
               ci.{$ciQtyCol} AS quantity,
               p.{$pNameCol} AS name,
               {$priceSelect}
        FROM cart_items ci
        JOIN products p ON ci.{$ciProdCol} = p.{$pIdCol}
        WHERE ci.{$ciCartCol} = ?
        ORDER BY ci.{$ciIdCol} DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userCartId]);
    $cartItems = $stmt->fetchAll();

    foreach ($cartItems as $item) {
        $q = max(1, (int)($item['quantity'] ?? 1));
        $pr = (float)($item['unit_price'] ?? 0);
        $totalUnits += $q;
        $subtotal += ($q * $pr);
    }
}

if (empty($cartItems)) {
    header('Location: /kitchen/cart.php');
    exit;
}

$recipientName = trim((string)($_POST['recipient_name'] ?? ($_SESSION['user_name'] ?? $_SESSION['name'] ?? '')));
$phone         = trim((string)($_POST['phone'] ?? ''));
$city          = trim((string)($_POST['city'] ?? 'Rajshahi'));
$addressLine   = trim((string)($_POST['address_line'] ?? ($_SESSION['address'] ?? '')));
$paymentMethod = trim((string)($_POST['payment_method'] ?? 'Cash on Delivery'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_order') {
    if ($recipientName === '' || $phone === '' || $addressLine === '') {
        $pageError = 'Please fill in your name, phone number, and delivery address.';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Resolve or create address_id in addresses table
            $addressId = null;
            $addrCols = kitchen_checkout_cols($pdo, 'addresses');
            if (!empty($addrCols)) {
                $addrIdCol = in_array('address_id', $addrCols, true) ? 'address_id' : (in_array('id', $addrCols, true) ? 'id' : null);
                if ($addrIdCol) {
                    $insertCols = [];
                    $placeholders = [];
                    $insertVals = [];

                    if (in_array('user_id', $addrCols, true)) {
                        $insertCols[] = '`user_id`';
                        $placeholders[] = '?';
                        $insertVals[] = $userId;
                    }

                    foreach ($addrCols as $col) {
                        if ($col === $addrIdCol || $col === 'user_id') {
                            continue;
                        }
                        $colLower = strtolower($col);
                        if (str_contains($colLower, 'created') || str_contains($colLower, 'updated')) {
                            continue;
                        }
                        if (str_contains($colLower, 'name') || str_contains($colLower, 'recipient') || str_contains($colLower, 'full_name')) {
                            $insertCols[] = "`{$col}`";
                            $placeholders[] = '?';
                            $insertVals[] = $recipientName;
                        } elseif (str_contains($colLower, 'phone') || str_contains($colLower, 'mobile')) {
                            $insertCols[] = "`{$col}`";
                            $placeholders[] = '?';
                            $insertVals[] = $phone;
                        } elseif (str_contains($colLower, 'city') || str_contains($colLower, 'division')) {
                            $insertCols[] = "`{$col}`";
                            $placeholders[] = '?';
                            $insertVals[] = $city !== '' ? $city : 'Rajshahi';
                        } elseif (str_contains($colLower, 'address') || str_contains($colLower, 'street') || str_contains($colLower, 'line')) {
                            $insertCols[] = "`{$col}`";
                            $placeholders[] = '?';
                            $insertVals[] = $addressLine;
                        }
                    }

                    if (!empty($insertCols)) {
                        $addrSql = "INSERT INTO addresses (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
                        $addrStmt = $pdo->prepare($addrSql);
                        $addrStmt->execute($insertVals);
                        $newAddrId = (int)$pdo->lastInsertId();
                        if ($newAddrId > 0) {
                            $addressId = $newAddrId;
                        }
                    }

                    if ($addressId === null) {
                        $qAddr = $pdo->query("SELECT `{$addrIdCol}` FROM addresses ORDER BY `{$addrIdCol}` DESC LIMIT 1");
                        $foundId = (int)$qAddr->fetchColumn();
                        if ($foundId > 0) {
                            $addressId = $foundId;
                        }
                    }
                }
            }

            // 2. Insert into orders table
            $ordCols = kitchen_checkout_cols($pdo, 'orders');
            $orderId = 0;
            if (!empty($ordCols)) {
                $oCols = [];
                $oPlaceholders = [];
                $oVals = [];

                if (in_array('user_id', $ordCols, true)) {
                    $oCols[] = '`user_id`';
                    $oPlaceholders[] = '?';
                    $oVals[] = $userId;
                } elseif (in_array('customer_id', $ordCols, true)) {
                    $oCols[] = '`customer_id`';
                    $oPlaceholders[] = '?';
                    $oVals[] = $userId;
                }

                if (in_array('address_id', $ordCols, true) && $addressId !== null) {
                    $oCols[] = '`address_id`';
                    $oPlaceholders[] = '?';
                    $oVals[] = $addressId;
                }

                foreach (['total_amount', 'total_price', 'total', 'grand_total', 'amount'] as $amtCol) {
                    if (in_array($amtCol, $ordCols, true)) {
                        $oCols[] = "`{$amtCol}`";
                        $oPlaceholders[] = '?';
                        $oVals[] = $subtotal;
                        break;
                    }
                }

                if (in_array('status', $ordCols, true)) {
                    $oCols[] = '`status`';
                    $oPlaceholders[] = '?';
                    $oVals[] = 'Pending';
                } elseif (in_array('order_status', $ordCols, true)) {
                    $oCols[] = '`order_status`';
                    $oPlaceholders[] = '?';
                    $oVals[] = 'Pending';
                }

                if (in_array('delivery_address', $ordCols, true)) {
                    $oCols[] = '`delivery_address`';
                    $oPlaceholders[] = '?';
                    $oVals[] = $addressLine . ($city !== '' ? ', ' . $city : '');
                } elseif (in_array('address', $ordCols, true)) {
                    $oCols[] = '`address`';
                    $oPlaceholders[] = '?';
                    $oVals[] = $addressLine . ($city !== '' ? ', ' . $city : '');
                }

                if (in_array('phone', $ordCols, true)) {
                    $oCols[] = '`phone`';
                    $oPlaceholders[] = '?';
                    $oVals[] = $phone;
                }

                if (in_array('payment_method', $ordCols, true)) {
                    $oCols[] = '`payment_method`';
                    $oPlaceholders[] = '?';
                    $oVals[] = $paymentMethod;
                }

                if (!empty($oCols)) {
                    $ordSql = "INSERT INTO orders (" . implode(', ', $oCols) . ") VALUES (" . implode(', ', $oPlaceholders) . ")";
                    $ordStmt = $pdo->prepare($ordSql);
                    $ordStmt->execute($oVals);
                    $orderId = (int)$pdo->lastInsertId();
                }
            }

            // 3. Optional order_items insert if table exists
            $oiCols = kitchen_checkout_cols($pdo, 'order_items');
            if ($orderId > 0 && !empty($oiCols) && in_array('order_id', $oiCols, true) && in_array('product_id', $oiCols, true)) {
                $qtyTargetCol = in_array('quantity', $oiCols, true) ? 'quantity' : (in_array('qty', $oiCols, true) ? 'qty' : null);
                $priceTargetCol = in_array('price', $oiCols, true) ? 'price' : (in_array('unit_price', $oiCols, true) ? 'unit_price' : null);

                foreach ($cartItems as $item) {
                    $iCols = ['`order_id`', '`product_id`'];
                    $iPlaceholders = ['?', '?'];
                    $iVals = [$orderId, (int)$item['product_id']];

                    if ($qtyTargetCol) {
                        $iCols[] = "`{$qtyTargetCol}`";
                        $iPlaceholders[] = '?';
                        $iVals[] = max(1, (int)$item['quantity']);
                    }
                    if ($priceTargetCol) {
                        $iCols[] = "`{$priceTargetCol}`";
                        $iPlaceholders[] = '?';
                        $iVals[] = (float)$item['unit_price'];
                    }

                    $oiSql = "INSERT INTO order_items (" . implode(', ', $iCols) . ") VALUES (" . implode(', ', $iPlaceholders) . ")";
                    $oiStmt = $pdo->prepare($oiSql);
                    $oiStmt->execute($iVals);
                }
            }

            // 4. Clear cart_items
            $clearStmt = $pdo->prepare("DELETE FROM cart_items WHERE {$ciCartCol} = ?");
            $clearStmt->execute([$userCartId]);

            $pdo->commit();

            $targetPage = file_exists(__DIR__ . '/my_orders.php')
                ? '/kitchen/my_orders.php'
                : '/kitchen/shop.php?ordered=1';

            header('Location: ' . $targetPage);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pageError = 'Could not complete order: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
    :root,
    html[data-theme="light"] {
        --chk-surface: #ffffff;
        --chk-surface-alt: #f3f7f4;
        --chk-text: #0f172a;
        --chk-text-muted: #475569;
        --chk-border: #dce6dc;
    }

    html[data-theme="dark"] {
        --chk-surface: #131b2b;
        --chk-surface-alt: #1b2538;
        --chk-text: #f8fafc;
        --chk-text-muted: #cbd5e1;
        --chk-border: #263349;
    }

    .checkout-card,
    html[data-theme="dark"] .checkout-card {
        border: 1px solid var(--chk-border) !important;
        border-radius: 18px;
        background-color: var(--chk-surface) !important;
        color: var(--chk-text) !important;
    }

    .checkout-card .text-muted,
    html[data-theme="dark"] .checkout-card .text-muted {
        color: var(--chk-text-muted) !important;
    }

    html[data-theme="dark"] .checkout-card .form-control,
    html[data-theme="dark"] .checkout-card .form-select {
        background-color: var(--chk-surface-alt) !important;
        border-color: #2d3c56 !important;
        color: var(--chk-text) !important;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-2">Step 2 of 2</span>
        <h2 class="fw-bold mb-0">Delivery &amp; Order Information</h2>
    </div>
    <a href="/kitchen/cart.php" class="btn btn-outline-success rounded-pill px-4 fw-semibold">← Back to Cart</a>
</div>

<?php if ($pageError !== ''): ?>
    <div class="alert alert-danger rounded-3 small py-2"><?= htmlspecialchars($pageError) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="checkout-card p-4 shadow-sm">
            <h5 class="fw-bold mb-3">Shipping Details</h5>
            <form method="POST" action="checkout.php">
                <input type="hidden" name="action" value="confirm_order">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Recipient Name</label>
                        <input type="text" name="recipient_name" class="form-control rounded-3" value="<?= htmlspecialchars($recipientName) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control rounded-3" placeholder="017XXXXXXXX" value="<?= htmlspecialchars($phone) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">City / Division</label>
                        <input type="text" name="city" class="form-control rounded-3" value="<?= htmlspecialchars($city) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Payment Method</label>
                        <select name="payment_method" class="form-select rounded-3">
                            <option value="Cash on Delivery" <?= $paymentMethod === 'Cash on Delivery' ? 'selected' : '' ?>>Cash on Delivery</option>
                            <option value="bKash / Mobile Banking" <?= $paymentMethod === 'bKash / Mobile Banking' ? 'selected' : '' ?>>bKash / Mobile Banking</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Full Delivery Address</label>
                        <textarea name="address_line" rows="3" class="form-control rounded-3" placeholder="House, road, area, landmarks..." required><?= htmlspecialchars($addressLine) ?></textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit"
                            class="btn w-100 rounded-pill py-2.5 fw-bold"
                            style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">
                        Confirm &amp; Place Order →
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="checkout-card p-4 shadow-sm">
            <h5 class="fw-bold mb-3">Items in Order (<?= $totalUnits ?>)</h5>
            <div class="vstack gap-2 mb-3">
                <?php foreach ($cartItems as $item): ?>
                    <?php
                    $q = max(1, (int)($item['quantity'] ?? 1));
                    $p = (float)($item['unit_price'] ?? 0);
                    ?>
                    <div class="d-flex justify-content-between small border-bottom pb-2">
                        <div>
                            <span class="fw-semibold"><?= htmlspecialchars((string)$item['name']) ?></span>
                            <span class="text-muted">× <?= $q ?></span>
                        </div>
                        <span class="fw-semibold">৳<?= number_format($q * $p, 0) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between fw-bold fs-5 pt-2">
                <span>Total Payable</span>
                <span class="text-success">৳<?= number_format($subtotal, 0) ?></span>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>