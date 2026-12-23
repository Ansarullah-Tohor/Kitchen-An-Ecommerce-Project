<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_admin();

$current_admin_page = basename($_SERVER['PHP_SELF'] ?? '');

$adminDisplayName = trim((string)($_SESSION['user_name'] ?? $_SESSION['name'] ?? 'Admin'));
if ($adminDisplayName === '') {
    $adminDisplayName = 'Admin';
}

// Strip leading "Md" / "Md." / "MD" / "Mohammad" / "Mohd" before picking initial
$cleanedForInitial = preg_replace('/^(?:md\.?|mohammad|mohd\.?)\s+/i', '', $adminDisplayName);
$cleanedForInitial = trim((string)$cleanedForInitial);
if ($cleanedForInitial === '') {
    $cleanedForInitial = $adminDisplayName;
}

if (function_exists('mb_substr') && function_exists('mb_strtoupper')) {
    $adminInitial = mb_strtoupper(mb_substr($cleanedForInitial, 0, 1, 'UTF-8'), 'UTF-8');
} else {
    $adminInitial = strtoupper(substr($cleanedForInitial, 0, 1));
}
if ($adminInitial === '') {
    $adminInitial = 'A';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — Kitchen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/kitchen/assets/css/style.css">
    <style>
        :root {
            --adm-bg-page: #f6f9f6;
            --adm-bg-surface: #ffffff;
            --adm-bg-surface-alt: #eef4ee;
            --adm-bg-nav: #ffffff;
            --adm-text-primary: #0f172a;
            --adm-text-secondary: #475569;
            --adm-border: #dce6dc;
            --adm-accent: #16a34a;
            --adm-accent-hover: #15803d;
            --adm-accent-soft: rgba(22, 163, 74, 0.12);
            --adm-spice: #ea580c;
            --adm-spice-soft: rgba(234, 88, 12, 0.12);
            --adm-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
        }

        html, body {
            max-width: 100vw;
            overflow-x: hidden;
        }

        body {
            background-color: var(--adm-bg-page);
            color: var(--adm-text-primary);
        }

        nav.admin-navbar {
            position: sticky;
            top: 0;
            z-index: 1050;
            max-width: 100vw;
            background-color: var(--adm-bg-nav);
            color: var(--adm-text-primary);
            opacity: 1;
            visibility: visible;
            border-bottom: 1px solid var(--adm-border);
            box-shadow: var(--adm-shadow);
        }

        nav.admin-navbar .admin-brand,
        nav.admin-navbar .admin-brand:hover {
            color: var(--adm-text-primary);
            white-space: nowrap;
            flex-shrink: 0;
        }

        nav.admin-navbar .nav-link {
            color: var(--adm-text-primary);
            font-size: 0.85rem;
            font-weight: 600;
            padding: 5px 8px;
            border-radius: 999px;
            white-space: nowrap;
            transition: all 0.15s ease;
        }

        nav.admin-navbar .nav-link:hover,
        nav.admin-navbar .nav-link:focus {
            color: var(--adm-accent);
            background-color: var(--adm-accent-soft);
        }

        nav.admin-navbar .nav-link.active {
            color: #ffffff;
            background-color: var(--adm-accent);
            font-weight: 700;
        }

        .admin-nav-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: nowrap;
            min-width: 0;
            max-width: 100%;
        }

        @media (max-width: 1199.98px) {
            .admin-nav-actions {
                flex-wrap: wrap;
                padding-top: 8px;
            }
        }

        .admin-storefront-link {
            display: inline-flex;
            align-items: center;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
            background-color: var(--adm-bg-surface-alt);
            color: var(--adm-text-primary);
            border: 1px solid var(--adm-border);
            transition: all 0.15s ease;
        }

        .admin-storefront-link:hover,
        .admin-storefront-link:focus {
            background-color: var(--adm-accent);
            border-color: var(--adm-accent);
            color: #ffffff;
        }

        .admin-user-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid var(--adm-accent);
            background-color: var(--adm-accent-soft);
            color: var(--adm-accent);
            font-size: 0.84rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            flex-shrink: 0;
        }

        .admin-user-circle::after {
            display: none;
        }

        .admin-user-circle:hover,
        .admin-user-circle:focus,
        .admin-user-circle.show {
            background-color: var(--adm-accent);
            color: #ffffff;
        }

        .admin-user-menu {
            background-color: var(--adm-bg-surface);
            border: 1px solid var(--adm-border);
            border-radius: 12px;
            box-shadow: var(--adm-shadow);
            padding: 6px;
            min-width: 180px;
        }

        .admin-user-menu .dropdown-item {
            color: var(--adm-text-primary);
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 600;
        }

        .admin-user-menu .dropdown-item:hover {
            background-color: var(--adm-accent-soft);
            color: var(--adm-accent);
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg admin-navbar shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand admin-brand fw-bold" href="/kitchen/admin/dashboard.php">🛠 Kitchen Admin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto flex-wrap">
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'dashboard.php' ? 'active' : '' ?>" href="/kitchen/admin/dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'manage_recipes.php' ? 'active' : '' ?>" href="/kitchen/admin/manage_recipes.php">Recipes</a></li>
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'manage_categories.php' ? 'active' : '' ?>" href="/kitchen/admin/manage_categories.php">Categories</a></li>
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'manage_ingredients.php' ? 'active' : '' ?>" href="/kitchen/admin/manage_ingredients.php">Ingredients</a></li>
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'manage_products.php' ? 'active' : '' ?>" href="/kitchen/admin/manage_products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'manage_stock.php' ? 'active' : '' ?>" href="/kitchen/admin/manage_stock.php">Stock</a></li>
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'manage_orders.php' ? 'active' : '' ?>" href="/kitchen/admin/manage_orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'manage_customers.php' ? 'active' : '' ?>" href="/kitchen/admin/manage_customers.php">Customers</a></li>
                <li class="nav-item"><a class="nav-link <?= $current_admin_page === 'manage_reviews.php' ? 'active' : '' ?>" href="/kitchen/admin/manage_reviews.php">Reviews</a></li>
            </ul>
            <div class="admin-nav-actions">
                <a href="/kitchen/index.php" class="admin-storefront-link">Storefront</a>
                <div class="dropdown">
                    <button type="button"
                            class="btn admin-user-circle dropdown-toggle"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            title="<?= htmlspecialchars($adminDisplayName) ?>"
                            aria-label="<?= htmlspecialchars($adminDisplayName) ?>">
                        <span><?= htmlspecialchars($adminInitial) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end admin-user-menu">
                        <li class="px-3 py-1">
                            <div class="fw-bold small text-truncate" style="max-width: 155px;"><?= htmlspecialchars($adminDisplayName) ?></div>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item text-danger" href="/kitchen/logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>

<main class="container mb-5">