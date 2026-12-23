<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header('Location: /kitchen/auth.php?tab=login');
    exit;
}

$validatorsPath = __DIR__ . '/includes/validators.php';
if (file_exists($validatorsPath)) {
    require_once $validatorsPath;
} else {
    function normalize_bd_phone(string $rawPhone): string
    {
        $digits = preg_replace('/\D+/', '', $rawPhone) ?? '';
        if (strpos($digits, '880') === 0 && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        }
        return $digits;
    }

    function is_valid_bd_phone(string $phone): bool
    {
        return (bool)preg_match('/^01[3-9][0-9]{8}$/', $phone);
    }
}

function kitchen_users_columns(PDO $pdo): array
{
    $cols = [];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users");
        foreach ($stmt->fetchAll() as $row) {
            if (!empty($row['Field'])) {
                $cols[] = (string)$row['Field'];
            }
        }
    } catch (Throwable $e) {
        // Fallback
    }

    $idCol = in_array('user_id', $cols, true) ? 'user_id' : (in_array('id', $cols, true) ? 'id' : 'user_id');
    $nameCol = in_array('full_name', $cols, true) ? 'full_name' : (in_array('name', $cols, true) ? 'name' : 'full_name');

    return [
        'all'       => $cols,
        'id'        => $idCol,
        'name'      => $nameCol,
        'has_email' => in_array('email', $cols, true),
        'has_phone' => in_array('phone', $cols, true),
        'has_addr'  => in_array('address', $cols, true),
        'has_created' => in_array('created_at', $cols, true),
    ];
}

$userId = (int)$_SESSION['user_id'];
$uCols = kitchen_users_columns($pdo);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $newName  = trim($_POST['name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newPhone = normalize_bd_phone((string)($_POST['phone'] ?? ''));
    $newAddr  = trim($_POST['address'] ?? '');

    if ($newName === '') {
        $error = 'Full name cannot be empty.';
    } elseif ($uCols['has_email'] && ($newEmail === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL))) {
        $error = 'Please enter a valid email address.';
    } elseif ($uCols['has_phone'] && !is_valid_bd_phone($newPhone)) {
        $error = 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678). Letters and symbols are not allowed.';
    } else {
        try {
            $sets = ["{$uCols['name']} = ?"];
            $params = [$newName];

            if ($uCols['has_email']) {
                $sets[] = "email = ?";
                $params[] = $newEmail;
            }
            if ($uCols['has_phone']) {
                $sets[] = "phone = ?";
                $params[] = $newPhone;
            }
            if ($uCols['has_addr']) {
                $sets[] = "address = ?";
                $params[] = $newAddr;
            }

            $params[] = $userId;
            $updSql = "UPDATE users SET " . implode(', ', $sets) . " WHERE {$uCols['id']} = ?";
            $updStmt = $pdo->prepare($updSql);
            $updStmt->execute($params);

            $_SESSION['user_name'] = $newName;
            $success = 'Account details updated successfully.';
        } catch (Throwable $e) {
            $error = 'Could not update profile: ' . $e->getMessage();
        }
    }
}

$selectFields = ["{$uCols['id']} AS uid", "{$uCols['name']} AS uname"];
$selectFields[] = $uCols['has_email'] ? "email" : "'' AS email";
$selectFields[] = $uCols['has_phone'] ? "phone" : "'' AS phone";
$selectFields[] = $uCols['has_addr']  ? "address" : "'' AS address";
$selectFields[] = $uCols['has_created'] ? "created_at" : "NULL AS created_at";

$userStmt = $pdo->prepare("SELECT " . implode(', ', $selectFields) . " FROM users WHERE {$uCols['id']} = ? LIMIT 1");
$userStmt->execute([$userId]);
$userRow = $userStmt->fetch() ?: [
    'uid' => $userId,
    'uname' => $_SESSION['user_name'] ?? 'Member',
    'email' => '',
    'phone' => '',
    'address' => '',
    'created_at' => null,
];

$cartCount = 0;
try {
    $cStmt = $pdo->prepare("
        SELECT COALESCE(SUM(ci.quantity), 0)
        FROM cart c
        JOIN cart_items ci ON c.cart_id = ci.cart_id
        WHERE c.user_id = ?
    ");
    $cStmt->execute([$userId]);
    $cartCount = (int)$cStmt->fetchColumn();
} catch (Throwable $e) {
    $cartCount = 0;
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .account-hero {
        border: 1px solid var(--border-color, #e2e8e2);
        border-radius: 22px;
        background-image: linear-gradient(135deg, var(--accent-soft, rgba(22, 163, 74, 0.10)) 0%, var(--bg-surface, #ffffff) 58%, var(--spice-soft, rgba(234, 88, 12, 0.11)) 100%);
    }
    .account-avatar-badge {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        background: linear-gradient(135deg, #16a34a 0%, #ea580c 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        font-weight: 700;
        flex-shrink: 0;
    }
    .account-card {
        border: 1px solid var(--border-color, #e2e8e2);
        border-radius: 18px;
        background-color: var(--bg-surface, #ffffff);
    }
</style>

<section class="account-hero p-4 p-md-5 shadow-sm mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="account-avatar-badge">
                <?= htmlspecialchars(strtoupper(substr((string)($userRow['uname'] ?? 'U'), 0, 1))) ?>
            </div>
            <div>
                <span class="badge bg-success-subtle rounded-pill px-3 py-1 mb-1">Member Account</span>
                <h2 class="fw-bold mb-0"><?= htmlspecialchars((string)($userRow['uname'] ?? 'User')) ?></h2>
                <div class="text-muted small">
                    Account ID: #<?= (int)$userRow['uid'] ?>
                    <?php if (!empty($userRow['created_at'])): ?>
                        • Joined <?= htmlspecialchars(date('M d, Y', strtotime((string)$userRow['created_at']))) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="/kitchen/cart.php" class="btn btn-outline-success rounded-pill px-3 fw-semibold">
                🧺 Cart (<?= $cartCount ?>)
            </a>
            <a href="/kitchen/logout.php" class="btn btn-light border rounded-pill px-3 fw-semibold">
                Logout
            </a>
        </div>
    </div>
</section>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger rounded-3 small py-2"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success !== ''): ?>
    <div class="alert alert-success rounded-3 small py-2"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="account-card p-4 shadow-sm h-100">
            <h5 class="fw-bold mb-3">Account Overview</h5>
            <div class="mb-3">
                <div class="text-muted small">Full Name</div>
                <div class="fw-semibold"><?= htmlspecialchars((string)($userRow['uname'] ?? '—')) ?></div>
            </div>
            <?php if ($uCols['has_email']): ?>
                <div class="mb-3">
                    <div class="text-muted small">Email Address</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($userRow['email'] ?? '—')) ?></div>
                </div>
            <?php endif; ?>
            <?php if ($uCols['has_phone']): ?>
                <div class="mb-3">
                    <div class="text-muted small">Phone Number</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($userRow['phone'] ?? '—')) ?></div>
                </div>
            <?php endif; ?>
            <?php if ($uCols['has_addr']): ?>
                <div class="mb-0">
                    <div class="text-muted small">Delivery Address</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($userRow['address'] ?? 'Not set')) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="account-card p-4 shadow-sm">
            <h5 class="fw-bold mb-3">Edit Account Details</h5>
            <form method="POST" action="account.php" id="accountEditForm">
                <input type="hidden" name="action" value="update_profile">

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text"
                           name="name"
                           class="form-control rounded-3"
                           value="<?= htmlspecialchars((string)($userRow['uname'] ?? '')) ?>"
                           required>
                </div>

                <?php if ($uCols['has_email']): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address</label>
                        <input type="email"
                               name="email"
                               class="form-control rounded-3"
                               value="<?= htmlspecialchars((string)($userRow['email'] ?? '')) ?>"
                               required>
                    </div>
                <?php endif; ?>

                <?php if ($uCols['has_phone']): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone Number (11 Digits)</label>
                        <input type="tel"
                               name="phone"
                               id="accountPhoneInput"
                               class="form-control rounded-3"
                               placeholder="017XXXXXXXX"
                               inputmode="numeric"
                               pattern="01[3-9][0-9]{8}"
                               minlength="11"
                               maxlength="11"
                               value="<?= htmlspecialchars((string)($userRow['phone'] ?? '')) ?>"
                               required>
                        <div class="form-text">Only 11 digits starting with 01 (letters are blocked).</div>
                    </div>
                <?php endif; ?>

                <?php if ($uCols['has_addr']): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Delivery Address</label>
                        <textarea name="address"
                                  rows="2"
                                  class="form-control rounded-3"
                                  placeholder="House, road, area, city..."><?= htmlspecialchars((string)($userRow['address'] ?? '')) ?></textarea>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-brand rounded-pill px-4 py-2 fw-semibold">
                    Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const phoneInput = document.getElementById('accountPhoneInput');
    if (!phoneInput) return;

    const digitsOnly = (val) => String(val || '').replace(/\D+/g, '').slice(0, 11);

    phoneInput.addEventListener('input', () => {
        const cleaned = digitsOnly(phoneInput.value);
        if (phoneInput.value !== cleaned) {
            phoneInput.value = cleaned;
        }
    });

    phoneInput.addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text') || '';
        phoneInput.value = digitsOnly(text);
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>