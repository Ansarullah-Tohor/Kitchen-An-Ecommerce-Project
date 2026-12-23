<?php
require_once __DIR__ . '/config/db.php';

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

function kitchen_detect_users_schema(PDO $pdo): array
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
        // Fallback if SHOW COLUMNS fails
    }

    $nameCol = 'full_name';
    foreach (['full_name', 'name', 'username'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            $nameCol = $candidate;
            break;
        }
    }

    $passCol = 'password_hash';
    foreach (['password_hash', 'password'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            $passCol = $candidate;
            break;
        }
    }

    $idCol = 'user_id';
    foreach (['user_id', 'id'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            $idCol = $candidate;
            break;
        }
    }

    return [
        'id'        => $idCol,
        'name'      => $nameCol,
        'password'  => $passCol,
        'has_phone' => in_array('phone', $cols, true),
        'has_email' => in_array('email', $cols, true),
        'has_role'  => in_array('role', $cols, true),
    ];
}

function kitchen_flash_redirect(string $tab, string $type, string $message): void
{
    $_SESSION['auth_flash'] = [
        'tab'     => $tab,
        'type'    => $type,
        'message' => $message,
    ];
    header('Location: /kitchen/auth.php?tab=' . urlencode($tab));
    exit;
}

$schema = kitchen_detect_users_schema($pdo);

$flash = $_SESSION['auth_flash'] ?? null;
unset($_SESSION['auth_flash']);

$error = '';
$success = '';
$activeTab = $_GET['tab'] ?? ($flash['tab'] ?? 'login');
if (!in_array($activeTab, ['login', 'register'], true)) {
    $activeTab = 'login';
}

if (is_array($flash) && !empty($flash['message'])) {
    if (($flash['type'] ?? '') === 'success') {
        $success = (string)$flash['message'];
    } else {
        $error = (string)$flash['message'];
    }
}

$regName  = trim((string)($_SESSION['auth_reg_name'] ?? ''));
$regEmail = trim((string)($_SESSION['auth_reg_email'] ?? ''));
$regPhone = normalize_bd_phone((string)($_SESSION['auth_reg_phone'] ?? ''));
unset($_SESSION['auth_reg_name'], $_SESSION['auth_reg_email'], $_SESSION['auth_reg_phone']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'register') {
        $activeTab = 'register';
        $rName  = trim((string)($_POST['name'] ?? ''));
        $rEmail = trim((string)($_POST['email'] ?? ''));
        $cleanPhone = normalize_bd_phone((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $_SESSION['auth_reg_name'] = $rName;
        $_SESSION['auth_reg_email'] = $rEmail;
        $_SESSION['auth_reg_phone'] = $cleanPhone;

        if ($rName === '') {
            kitchen_flash_redirect('register', 'error', 'Full name is required.');
        } elseif ($rEmail === '' || !filter_var($rEmail, FILTER_VALIDATE_EMAIL)) {
            kitchen_flash_redirect('register', 'error', 'Please enter a valid email address.');
        } elseif (!is_valid_bd_phone($cleanPhone)) {
            kitchen_flash_redirect('register', 'error', 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678). Letters and symbols are not allowed.');
        } elseif (strlen($password) < 6) {
            kitchen_flash_redirect('register', 'error', 'Password must be at least 6 characters long.');
        } else {
            try {
                if ($schema['has_phone']) {
                    $checkStmt = $pdo->prepare("SELECT {$schema['id']} FROM users WHERE email = ? OR phone = ? LIMIT 1");
                    $checkStmt->execute([$rEmail, $cleanPhone]);
                } else {
                    $checkStmt = $pdo->prepare("SELECT {$schema['id']} FROM users WHERE email = ? LIMIT 1");
                    $checkStmt->execute([$rEmail]);
                }

                if ($checkStmt->fetch()) {
                    kitchen_flash_redirect('register', 'error', 'An account with this email or phone number already exists.');
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    if ($schema['has_phone']) {
                        $insStmt = $pdo->prepare("
                            INSERT INTO users ({$schema['name']}, email, phone, {$schema['password']})
                            VALUES (?, ?, ?, ?)
                        ");
                        $insStmt->execute([$rName, $rEmail, $cleanPhone, $hash]);
                    } else {
                        $insStmt = $pdo->prepare("
                            INSERT INTO users ({$schema['name']}, email, {$schema['password']})
                            VALUES (?, ?, ?)
                        ");
                        $insStmt->execute([$rName, $rEmail, $hash]);
                    }

                    unset($_SESSION['auth_reg_name'], $_SESSION['auth_reg_email'], $_SESSION['auth_reg_phone']);

                    $newUserId = (int)$pdo->lastInsertId();
                    $_SESSION['user_id'] = $newUserId;
                    $_SESSION['user_name'] = $rName;
                    $_SESSION['role'] = 'user';

                    header('Location: /kitchen/index.php');
                    exit;
                }
            } catch (Throwable $e) {
                kitchen_flash_redirect('register', 'error', 'Could not create account: ' . $e->getMessage());
            }
        }
    } elseif ($action === 'forgot_password') {
        $fpIdentity = trim((string)($_POST['fp_identity'] ?? ''));
        $newPass    = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if ($fpIdentity === '') {
            kitchen_flash_redirect('login', 'error', 'Please enter your registered email or phone number to reset password.');
        } elseif (strlen($newPass) < 6) {
            kitchen_flash_redirect('login', 'error', 'New password must be at least 6 characters long.');
        } elseif ($newPass !== $confirmPass) {
            kitchen_flash_redirect('login', 'error', 'New password and confirm password do not match.');
        } else {
            try {
                $normPhone = normalize_bd_phone($fpIdentity);
                if ($schema['has_phone']) {
                    $stmt = $pdo->prepare("
                        SELECT {$schema['id']} AS uid
                        FROM users
                        WHERE email = ? OR (phone != '' AND phone = ?)
                        LIMIT 1
                    ");
                    $stmt->execute([$fpIdentity, $normPhone !== '' ? $normPhone : $fpIdentity]);
                } else {
                    $stmt = $pdo->prepare("
                        SELECT {$schema['id']} AS uid
                        FROM users
                        WHERE email = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$fpIdentity]);
                }
                $foundUser = $stmt->fetch();

                if (!$foundUser) {
                    kitchen_flash_redirect('login', 'error', 'No account found with that email or phone number.');
                }

                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $updStmt = $pdo->prepare("UPDATE users SET {$schema['password']} = ? WHERE {$schema['id']} = ?");
                $updStmt->execute([$newHash, (int)$foundUser['uid']]);

                kitchen_flash_redirect('login', 'success', 'Password updated successfully. Please sign in with your new password.');
            } catch (Throwable $e) {
                kitchen_flash_redirect('login', 'error', 'Could not reset password: ' . $e->getMessage());
            }
        }
    } else {
        $activeTab = 'login';
        $loginIdentity = trim((string)($_POST['identity'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($loginIdentity === '' || $password === '') {
            kitchen_flash_redirect('login', 'error', 'Please enter your email/phone and password.');
        } else {
            try {
                $normPhone = normalize_bd_phone($loginIdentity);
                $roleSelect = $schema['has_role'] ? ', role AS urole' : '';

                if ($schema['has_phone']) {
                    $stmt = $pdo->prepare("
                        SELECT {$schema['id']} AS uid, {$schema['name']} AS uname, {$schema['password']} AS upass{$roleSelect}
                        FROM users
                        WHERE email = ? OR (phone != '' AND phone = ?)
                        LIMIT 1
                    ");
                    $stmt->execute([$loginIdentity, $normPhone !== '' ? $normPhone : $loginIdentity]);
                } else {
                    $stmt = $pdo->prepare("
                        SELECT {$schema['id']} AS uid, {$schema['name']} AS uname, {$schema['password']} AS upass{$roleSelect}
                        FROM users
                        WHERE email = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$loginIdentity]);
                }
                $user = $stmt->fetch();

                if ($user && password_verify($password, (string)$user['upass'])) {
                    $_SESSION['user_id'] = (int)$user['uid'];
                    $_SESSION['user_name'] = (string)$user['uname'];
                    $_SESSION['role'] = !empty($user['urole']) ? strtolower(trim((string)$user['urole'])) : 'user';
                    header('Location: /kitchen/index.php');
                    exit;
                } else {
                    kitchen_flash_redirect('login', 'error', 'Invalid credentials.');
                }
            } catch (Throwable $e) {
                kitchen_flash_redirect('login', 'error', 'Login failed: ' . $e->getMessage());
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
    :root,
    html[data-theme="light"] {
        --auth-surface: #ffffff;
        --auth-surface-alt: #f3f7f4;
        --auth-text: #0f172a;
        --auth-text-muted: #475569;
        --auth-border: #dce6dc;
        --auth-pill-bg: #eef4ef;
    }

    html[data-theme="dark"] {
        --auth-surface: #131b2b;
        --auth-surface-alt: #1b2538;
        --auth-text: #f8fafc;
        --auth-text-muted: #cbd5e1;
        --auth-border: #263349;
        --auth-pill-bg: #192336;
    }

    .auth-card,
    html[data-theme="dark"] .auth-card {
        background-color: var(--auth-surface) !important;
        color: var(--auth-text) !important;
        border: 1px solid var(--auth-border) !important;
        border-radius: 22px;
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.14);
    }

    .auth-card .form-label,
    .modal-content .form-label {
        color: var(--auth-text) !important;
    }

    .auth-card .form-text,
    .auth-card .text-muted,
    .modal-content .text-muted {
        color: var(--auth-text-muted) !important;
    }

    .auth-card .form-control,
    html[data-theme="dark"] .auth-card .form-control,
    .modal-content .form-control,
    html[data-theme="dark"] .modal-content .form-control {
        background-color: var(--auth-surface-alt) !important;
        border: 1px solid var(--auth-border) !important;
        color: var(--auth-text) !important;
        padding: 10px 14px;
    }

    .auth-card .form-control:focus,
    html[data-theme="dark"] .auth-card .form-control:focus,
    .modal-content .form-control:focus,
    html[data-theme="dark"] .modal-content .form-control:focus {
        border-color: #22c55e !important;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.20) !important;
    }

    .auth-tabs {
        background-color: var(--auth-pill-bg);
        padding: 5px;
        border-radius: 999px;
        border: 1px solid var(--auth-border);
    }

    .auth-tabs .nav-link {
        color: var(--auth-text-muted) !important;
        font-size: 0.88rem;
        padding: 8px 14px;
        transition: all 0.18s ease;
    }

    .auth-tabs .nav-link.active,
    html[data-theme="dark"] .auth-tabs .nav-link.active {
        background-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        box-shadow: 0 4px 12px rgba(34, 197, 94, 0.28);
    }

    .auth-forgot-link {
        color: #16a34a;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
    }

    html[data-theme="dark"] .auth-forgot-link {
        color: #4ade80;
    }

    .auth-forgot-link:hover {
        text-decoration: underline;
    }

    .auth-card .btn-brand,
    html[data-theme="light"] .auth-card .btn-brand,
    html[data-theme="dark"] .auth-card .btn-brand,
    .modal-content .btn-brand,
    html[data-theme="light"] .modal-content .btn-brand,
    html[data-theme="dark"] .modal-content .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .auth-card .btn-brand:hover,
    .auth-card .btn-brand:focus,
    html[data-theme="light"] .auth-card .btn-brand:hover,
    html[data-theme="dark"] .auth-card .btn-brand:hover,
    .modal-content .btn-brand:hover,
    .modal-content .btn-brand:focus {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }

    html[data-theme="dark"] .modal-content {
        background-color: var(--auth-surface) !important;
        color: var(--auth-text) !important;
        border: 1px solid var(--auth-border) !important;
    }

    html[data-theme="dark"] .btn-close {
        filter: invert(1) brightness(1.6);
    }
</style>

<div class="row justify-content-center my-4">
    <div class="col-md-6 col-lg-5">
        <div class="card auth-card p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-2">Kitchen Member Access</span>
                <h4 class="fw-bold mb-1">Welcome Back to Kitchen</h4>
                <p class="small text-muted mb-0">Sign in or create an account to save recipes, match pantry ingredients, and order groceries.</p>
            </div>

            <ul class="nav nav-pills nav-fill auth-tabs mb-4" id="authTabList">
                <li class="nav-item">
                    <button type="button"
                            class="nav-link rounded-pill fw-semibold <?= $activeTab === 'login' ? 'active' : '' ?>"
                            data-bs-toggle="pill"
                            data-bs-target="#loginPane"
                            data-auth-tab="login">Login</button>
                </li>
                <li class="nav-item">
                    <button type="button"
                            class="nav-link rounded-pill fw-semibold <?= $activeTab === 'register' ? 'active' : '' ?>"
                            data-bs-toggle="pill"
                            data-bs-target="#registerPane"
                            data-auth-tab="register">Create Account</button>
                </li>
            </ul>

            <div id="authAlertArea">
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger rounded-3 small py-2" id="authErrorAlert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success !== ''): ?>
                    <div class="alert alert-success rounded-3 small py-2" id="authSuccessAlert"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
            </div>

            <div class="tab-content">
                <div class="tab-pane fade <?= $activeTab === 'login' ? 'show active' : '' ?>" id="loginPane">
                    <form method="POST" action="auth.php?tab=login">
                        <input type="hidden" name="action" value="login">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email or Phone Number</label>
                            <input type="text" name="identity" class="form-control rounded-3" placeholder="e.g. name@example.com or 017XXXXXXXX" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control rounded-3" placeholder="Enter your password" required>
                        </div>
                        <div class="d-flex justify-content-end mb-4">
                            <a href="#" class="auth-forgot-link" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                                Forgot Password?
                            </a>
                        </div>
                        <button type="submit"
                                class="btn btn-brand w-100 rounded-pill py-2.5 fw-bold"
                                style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">Sign In</button>
                    </form>
                </div>

                <div class="tab-pane fade <?= $activeTab === 'register' ? 'show active' : '' ?>" id="registerPane">
                    <form method="POST" action="auth.php?tab=register" id="registerForm">
                        <input type="hidden" name="action" value="register">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Full Name</label>
                            <input type="text"
                                   name="name"
                                   class="form-control rounded-3"
                                   placeholder="Your full name"
                                   value="<?= htmlspecialchars($regName) ?>"
                                   required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email"
                                   name="email"
                                   class="form-control rounded-3"
                                   placeholder="name@example.com"
                                   value="<?= htmlspecialchars($regEmail) ?>"
                                   required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Phone Number (11 Digits)</label>
                            <input type="tel"
                                   name="phone"
                                   id="regPhoneInput"
                                   class="form-control rounded-3"
                                   placeholder="017XXXXXXXX"
                                   inputmode="numeric"
                                   pattern="01[3-9][0-9]{8}"
                                   minlength="11"
                                   maxlength="11"
                                   value="<?= htmlspecialchars($regPhone) ?>"
                                   required>
                            <div class="form-text">Only 11 digits starting with 01 (letters are blocked).</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Password</label>
                            <input type="password"
                                   name="password"
                                   class="form-control rounded-3"
                                   placeholder="At least 6 characters"
                                   minlength="6"
                                   required>
                        </div>
                        <button type="submit"
                                class="btn btn-brand w-100 rounded-pill py-2.5 fw-bold"
                                style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">Create Customer Account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Forgot Password Modal -->
<div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="forgotPasswordModalLabel">Reset Your Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="auth.php?tab=login">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="forgot_password">
                    <p class="small text-muted mb-3">Enter your registered email address or mobile number and set a new password.</p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email or Phone Number</label>
                        <input type="text" name="fp_identity" class="form-control rounded-3" placeholder="e.g. name@example.com or 017XXXXXXXX" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">New Password</label>
                        <input type="password" name="new_password" class="form-control rounded-3" placeholder="At least 6 characters" minlength="6" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control rounded-3" placeholder="Re-enter new password" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit"
                            class="btn btn-brand btn-sm rounded-pill px-4 fw-bold"
                            style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const phoneInput = document.getElementById('regPhoneInput');
    if (phoneInput) {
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
    }

    // Clear alerts on tab switch and keep ?tab= URL synced without reload
    const alertArea = document.getElementById('authAlertArea');
    const tabButtons = document.querySelectorAll('#authTabList button[data-auth-tab]');
    tabButtons.forEach((btn) => {
        btn.addEventListener('shown.bs.tab', () => {
            if (alertArea) {
                alertArea.innerHTML = '';
            }
            const tabName = btn.getAttribute('data-auth-tab');
            if (tabName && window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.replaceState({}, '', url.toString());
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>