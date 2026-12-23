<?php
require_once __DIR__ . '/admin_header.php';

$users = $pdo->query("
    SELECT user_id, name, email, phone, role, created_at
    FROM users
    ORDER BY created_at DESC
")->fetchAll();

$adminCount = 0;
foreach ($users as $usrRow) {
    if (strtolower((string)($usrRow['role'] ?? '')) === 'admin') {
        $adminCount++;
    }
}
?>

<style>
    .usr-adm-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    .usr-adm-card {
        border: 1px solid var(--adm-border) !important;
        border-radius: 18px !important;
        box-shadow: var(--adm-shadow) !important;
        overflow: hidden;
    }
    .usr-adm-table,
    html[data-theme="light"] .usr-adm-table,
    html[data-theme="dark"] .usr-adm-table {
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
    .usr-adm-table thead th,
    html[data-theme="dark"] .usr-adm-table thead th {
        background-color: var(--adm-bg-surface-alt) !important;
        color: var(--adm-text-primary) !important;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .usr-adm-table tbody td,
    html[data-theme="dark"] .usr-adm-table tbody td {
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .usr-adm-table tbody tr:hover td,
    html[data-theme="dark"] .usr-adm-table tbody tr:hover td {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-text-primary) !important;
    }
    .usr-role-admin {
        background-color: var(--adm-spice-soft) !important;
        color: var(--adm-spice) !important;
        border: 1px solid var(--adm-border);
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .usr-role-customer {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-accent) !important;
        border: 1px solid var(--adm-border);
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
</style>

<div class="usr-adm-header">
    <div>
        <h2 class="fw-bold mb-1">Registered Users &amp; Customers</h2>
        <p class="text-muted small mb-0">View registered accounts, contact details, roles, and registration dates.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-spice-soft); color: var(--adm-spice); border: 1px solid var(--adm-border);">
            <?= $adminCount ?> Admin
        </span>
        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-accent-soft); color: var(--adm-accent); border: 1px solid var(--adm-border);">
            <?= count($users) ?> Total Users
        </span>
    </div>
</div>

<div class="card usr-adm-card">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle usr-adm-table mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $isAdminRole = strtolower((string)($u['role'] ?? '')) === 'admin'; ?>
                        <tr>
                            <td class="text-muted fw-semibold">#<?= (int)$u['user_id'] ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars((string)$u['name']) ?></td>
                            <td><?= htmlspecialchars((string)$u['email']) ?></td>
                            <td><?= htmlspecialchars((string)$u['phone']) ?></td>
                            <td>
                                <span class="badge <?= $isAdminRole ? 'usr-role-admin' : 'usr-role-customer' ?>">
                                    <?= ucfirst(htmlspecialchars((string)$u['role'])) ?>
                                </span>
                            </td>
                            <td><small class="text-muted"><?= htmlspecialchars((string)$u['created_at']) ?></small></td>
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