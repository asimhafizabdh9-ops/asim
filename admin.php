<?php
require_once 'config.php';
require_once 'classes/Admin.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('HTTP/1.1 403 Forbidden');
    die('بدون صلاحيات');
}

$admin = new Admin($pdo);
if (!$admin->isAdmin($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    die('بدون صلاحيات');
}

$metrics = $admin->getSystemMetrics();
$users = $admin->getAllUsers(1, 10);
$transactions = $admin->getAllTransactions(1, 10);
$pending_transactions = $admin->getPendingTransactions();
$audit_logs = $admin->getAuditLogs(10);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الإدارة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #3a86ff;
            --bg: #0f172a;
            --bg-light: #111827;
            --card: #1e293b;
            --text: #f8fafc;
            --muted: #94a3b8;
            --success: #4ade80;
            --danger: #f87171;
            --warning: #facc15;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Cairo", sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }
        .container {
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
        }
        .sidebar {
            background: var(--card);
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            padding: 2rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            position: fixed;
            width: 280px;
            height: 100vh;
            overflow-y: auto;
        }
        .main {
            margin-right: 280px;
            padding: 2rem;
            overflow-y: auto;
        }
        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            text-align: center;
        }
        .nav {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .nav-item {
            padding: 0.75rem 1rem;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            transition: all 0.2s;
        }
        .nav-item:hover, .nav-item.active {
            background: var(--accent);
            color: white;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        header h1 {
            font-size: 2rem;
        }
        .logout-btn {
            padding: 0.5rem 1rem;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        .card {
            background: var(--card);
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .card h3 {
            margin-bottom: 1rem;
            color: var(--muted);
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        .card-value {
            font-size: 1.8rem;
            font-weight: 700;
        }
        .card-change {
            margin-top: 0.5rem;
            font-size: 0.85rem;
        }
        .card-change.positive {
            color: var(--success);
        }
        .card-change.negative {
            color: var(--danger);
        }
        .section {
            margin-bottom: 3rem;
        }
        .section-title {
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 600;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(58, 134, 255, 0.25);
        }
        .btn-danger {
            background: var(--danger);
        }
        .btn-success {
            background: var(--success);
        }
        table {
            width: 100%;
            background: var(--card);
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        th, td {
            padding: 1rem;
            text-align: right;
            border-bottom: 1px solid rgba(148, 163, 184, 0.08);
        }
        th {
            background: rgba(148, 163, 184, 0.08);
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--muted);
        }
        tbody tr:hover {
            background: rgba(148, 163, 184, 0.04);
        }
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-pending {
            background: rgba(250, 204, 21, 0.2);
            color: var(--warning);
        }
        .status-verified {
            background: rgba(74, 222, 128, 0.2);
            color: var(--success);
        }
        .status-rejected {
            background: rgba(248, 113, 113, 0.2);
            color: var(--danger);
        }
        .actions {
            display: flex;
            gap: 0.5rem;
        }
        .btn-small {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
        }
        @media (max-width: 1024px) {
            .sidebar {
                width: 200px;
            }
            .main {
                margin-right: 200px;
            }
        }
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
            }
            .sidebar {
                display: none;
            }
            .main {
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <div class="logo">🔧 الإدارة</div>
            <nav class="nav">
                <a href="#metrics" class="nav-item active">المقاييس</a>
                <a href="#users" class="nav-item">المستخدمون</a>
                <a href="#transactions" class="nav-item">المعاملات</a>
                <a href="#audit" class="nav-item">السجلات</a>
                <a href="#fees" class="nav-item">العمولات</a>
                <a href="auth.php?action=logout" class="nav-item">تسجيل الخروج</a>
            </nav>
        </aside>

        <main class="main">
            <header>
                <h1>لوحة تحكم الإدارة</h1>
                <a href="auth.php?action=logout" class="logout-btn">خروج</a>
            </header>

            <section id="metrics" class="section">
                <div class="section-title">المقاييس الرئيسية</div>
                <div class="grid">
                    <div class="card">
                        <h3>إجمالي المستخدمين</h3>
                        <div class="card-value"><?php echo $metrics['total_users']; ?></div>
                        <div class="card-change positive">+<?php echo $metrics['verified_users']; ?> معرّف</div>
                    </div>
                    <div class="card">
                        <h3>إجمالي المعاملات</h3>
                        <div class="card-value"><?php echo $metrics['total_transactions']; ?></div>
                    </div>
                    <div class="card">
                        <h3>حجم التداول</h3>
                        <div class="card-value">$<?php echo number_format($metrics['trading_volume'] ?? 0, 0); ?></div>
                    </div>
                    <div class="card">
                        <h3>العمولات المجمعة</h3>
                        <div class="card-value">$<?php echo number_format($metrics['total_fees_collected'] ?? 0, 2); ?></div>
                    </div>
                </div>
            </section>

            <section id="transactions" class="section">
                <div class="section-title">المعاملات المعلقة</div>
                <table>
                    <thead>
                        <tr>
                            <th>المستخدم</th>
                            <th>النوع</th>
                            <th>الحالة</th>
                            <th>الكود</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_transactions as $tx): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tx['email']); ?></td>
                            <td><?php echo $tx['transaction_type']; ?></td>
                            <td><span class="status-badge status-pending"><?php echo $tx['status']; ?></span></td>
                            <td><?php echo htmlspecialchars($tx['reference_code']); ?></td>
                            <td class="actions">
                                <button class="btn btn-small btn-success" onclick="confirmTx(<?php echo $tx['id']; ?>)">تأكيد</button>
                                <button class="btn btn-small btn-danger">رفض</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section id="users" class="section">
                <div class="section-title">إدارة المستخدمين</div>
                <table>
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>التحقق</th>
                            <th>التاريخ</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><span class="status-badge status-<?php echo $u['kyc_status']; ?>"><?php echo $u['kyc_status']; ?></span></td>
                            <td><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                            <td class="actions">
                                <button class="btn btn-small" onclick="viewUser(<?php echo $u['id']; ?>)">عرض</button>
                                <?php if ($u['kyc_status'] === 'pending'): ?>
                                <button class="btn btn-small btn-success" onclick="approveKYC(<?php echo $u['id']; ?>)">موافقة</button>
                                <button class="btn btn-small btn-danger" onclick="rejectKYC(<?php echo $u['id']; ?>)">رفض</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section id="audit" class="section">
                <div class="section-title">سجل الأنشطة</div>
                <table>
                    <thead>
                        <tr>
                            <th>الإجراء</th>
                            <th>المستخدم</th>
                            <th>التاريخ</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($audit_logs as $log): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($log['action']); ?></td>
                            <td><?php echo htmlspecialchars($log['email'] ?? 'System'); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($log['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <script>
        async function confirmTx(txId) {
            const res = await fetch('api_admin.php?action=confirm-transaction', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({transaction_id: txId})
            });
            const data = await res.json();
            alert(data.message);
            if (data.success) location.reload();
        }

        async function approveKYC(userId) {
            const res = await fetch('api_admin.php?action=approve-kyc', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({user_id: userId})
            });
            const data = await res.json();
            alert(data.message);
            if (data.success) location.reload();
        }

        async function rejectKYC(userId) {
            const reason = prompt('السبب:');
            if (!reason) return;
            
            const res = await fetch('api_admin.php?action=reject-kyc', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({user_id: userId, reason})
            });
            const data = await res.json();
            alert(data.message);
            if (data.success) location.reload();
        }

        function viewUser(userId) {
            fetch('api_admin.php?action=user-details&user_id=' + userId)
                .then(r => r.json())
                .then(data => {
                    alert(JSON.stringify(data.user, null, 2));
                });
        }
    </script>
</body>
</html>
