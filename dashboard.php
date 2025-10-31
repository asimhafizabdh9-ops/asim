<?php
require_once 'config.php';
require_once 'classes/User.php';
require_once 'classes/Wallet.php';
require_once 'classes/Transaction.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin']) {
    header('Location: trading.php');
    exit;
}

$user_class = new User($pdo);
$user = $user_class->getUserById($_SESSION['user_id']);
$wallet_class = new Wallet($pdo);
$wallets = $wallet_class->getUserWallets($_SESSION['user_id']);
$transaction_class = new Transaction($pdo);
$recent_transactions = $transaction_class->getUserTransactions($_SESSION['user_id'], 10);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - منصة العملات الرقمية</title>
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
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        .sidebar {
            background: var(--card);
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            padding: 2rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.75rem;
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
            transition: all 0.2s;
            text-decoration: none;
            color: inherit;
        }
        .nav-item:hover, .nav-item.active {
            background: var(--accent);
            color: white;
        }
        .main-content {
            padding: 2rem;
            overflow-y: auto;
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
        .user-info {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        .user-status {
            padding: 0.5rem 1rem;
            background: var(--card);
            border-radius: 8px;
            font-size: 0.9rem;
        }
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-verified {
            background: rgba(74, 222, 128, 0.2);
            color: var(--success);
        }
        .status-pending {
            background: rgba(250, 204, 21, 0.2);
            color: #facc15;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
            margin-bottom: 0.5rem;
        }
        .card-subtext {
            color: var(--muted);
            font-size: 0.85rem;
        }
        .section {
            margin-bottom: 3rem;
        }
        .section-title {
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: none;
            background: var(--accent);
            color: white;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 600;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(58, 134, 255, 0.25);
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
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 100;
            align-items: center;
            justify-content: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .close-btn {
            background: none;
            border: none;
            color: var(--text);
            font-size: 1.5rem;
            cursor: pointer;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        input, select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.5);
            color: inherit;
            font: inherit;
        }
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
            }
            .sidebar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <div class="logo">₿ نبضة التشفير</div>
            <nav class="nav">
                <a href="#wallets" class="nav-item active">المحافظ</a>
                <a href="#trading" class="nav-item">التداول</a>
                <a href="#history" class="nav-item">السجل</a>
                <a href="#settings" class="nav-item">الإعدادات</a>
                <a href="auth.php?action=logout" class="nav-item">تسجيل الخروج</a>
            </nav>
        </aside>

        <main class="main-content">
            <header>
                <h1>لوحة التحكم</h1>
                <div class="user-info">
                    <div class="user-status">
                        <div><?php echo htmlspecialchars($user['full_name']); ?></div>
                        <span class="status-badge status-<?php echo $user['kyc_status']; ?>">
                            <?php echo $user['kyc_status'] === 'verified' ? 'معرّف' : 'قيد التحقق'; ?>
                        </span>
                    </div>
                </div>
            </header>

            <section id="wallets" class="section">
                <div class="section-title">
                    <span>المحافظ الرقمية</span>
                    <button class="btn" onclick="showModal('newWalletModal')">إضافة محفظة</button>
                </div>
                <div class="grid">
                    <?php foreach ($wallets as $wallet): ?>
                    <div class="card">
                        <h3><?php echo htmlspecialchars($wallet['coin_symbol']); ?></h3>
                        <div class="card-value"><?php echo number_format($wallet['balance'], 8); ?></div>
                        <div class="card-subtext">
                            نوع: <?php echo $wallet['wallet_type'] === 'hot' ? 'ساخنة' : 'باردة'; ?><br>
                            الحالة: <?php echo $wallet['status']; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section id="trading" class="section">
                <div class="section-title">التداول</div>
                <div class="grid">
                    <button class="btn" onclick="showModal('buyModal')" style="grid-column: 1;">شراء</button>
                    <button class="btn" onclick="showModal('sellModal')" style="grid-column: 2;">بيع</button>
                    <button class="btn" onclick="showModal('convertModal')" style="grid-column: 3;">تحويل</button>
                </div>
            </section>

            <section id="history" class="section">
                <div class="section-title">السجل</div>
                <table>
                    <thead>
                        <tr>
                            <th>النوع</th>
                            <th>الحالة</th>
                            <th>المبلغ</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $tx): ?>
                        <tr>
                            <td><?php echo $tx['transaction_type']; ?></td>
                            <td><?php echo $tx['status']; ?></td>
                            <td><?php echo $tx['from_amount'] ?? 'N/A'; ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($tx['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <div id="newWalletModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>إضافة محفظة جديدة</h2>
                <button class="close-btn" onclick="closeModal('newWalletModal')">×</button>
            </div>
            <form onsubmit="createWallet(event)">
                <div class="form-group">
                    <label>العملة</label>
                    <select id="coinSelect" required>
                        <option value="">اختر عملة</option>
                        <option value="BTC">Bitcoin</option>
                        <option value="ETH">Ethereum</option>
                        <option value="USDT">Tether</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>نوع المحفظة</label>
                    <select id="walletType">
                        <option value="hot">ساخنة (للتداول)</option>
                        <option value="cold">باردة (للتخزين)</option>
                    </select>
                </div>
                <button type="submit" class="btn">إنشاء</button>
            </form>
        </div>
    </div>

    <script>
        function showModal(id) {
            document.getElementById(id).classList.add('active');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        async function createWallet(e) {
            e.preventDefault();
            const coin = document.getElementById('coinSelect').value;
            const type = document.getElementById('walletType').value;
            
            const res = await fetch('api_wallet.php?action=create', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({coin_symbol: coin, wallet_type: type})
            });
            const data = await res.json();
            alert(data.message);
            if (data.success) location.reload();
        }
    </script>
</body>
</html>
