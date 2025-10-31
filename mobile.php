<?php
require_once 'config.php';
require_once 'security.php';
require_once 'classes/User.php';
require_once 'classes/Wallet.php';
require_once 'classes/Transaction.php';

requireAuth();

$user_class = new User($pdo);
$user = $user_class->getUserById($_SESSION['user_id']);
$wallet_class = new Wallet($pdo);
$wallets = $wallet_class->getUserWallets($_SESSION['user_id']);
$transaction_class = new Transaction($pdo);
$recent_transactions = $transaction_class->getUserTransactions($_SESSION['user_id'], 5);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>نبضة التشفير - الجوال</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #3a86ff;
            --bg: #0f172a;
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
            -webkit-tap-highlight-color: transparent;
            -webkit-touch-callout: none;
        }

        html, body {
            width: 100%;
            height: 100%;
            font-family: "Cairo", sans-serif;
            background: var(--bg);
            color: var(--text);
            overflow-x: hidden;
        }

        body {
            padding-bottom: 80px;
        }

        .mobile-header {
            background: linear-gradient(135deg, var(--accent), #00b4d8);
            padding: 1rem;
            padding-top: max(1rem, env(safe-area-inset-top));
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .mobile-header h1 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .header-subtitle {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .container {
            padding: 1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .section {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--muted);
            text-transform: uppercase;
        }

        .balance-card {
            background: linear-gradient(135deg, var(--accent), #00b4d8);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 15px rgba(58, 134, 255, 0.2);
        }

        .balance-label {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }

        .balance-value {
            font-size: 2rem;
            font-weight: 700;
        }

        .balance-subtext {
            font-size: 0.8rem;
            opacity: 0.8;
            margin-top: 0.5rem;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: var(--card);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            color: inherit;
        }

        .action-btn:active {
            transform: scale(0.95);
            background: rgba(58, 134, 255, 0.1);
        }

        .action-btn-icon {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .action-btn-label {
            font-size: 0.85rem;
            font-weight: 600;
            text-align: center;
        }

        .transaction-item {
            background: var(--card);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .transaction-info h4 {
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .transaction-info p {
            font-size: 0.8rem;
            color: var(--muted);
        }

        .transaction-amount {
            text-align: right;
            font-weight: 600;
        }

        .transaction-amount.positive {
            color: var(--success);
        }

        .transaction-amount.negative {
            color: var(--danger);
        }

        .wallet-item {
            background: var(--card);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.04);
        }

        .wallet-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .wallet-name {
            font-weight: 600;
        }

        .wallet-balance {
            font-weight: 700;
            color: var(--accent);
        }

        .wallet-type {
            font-size: 0.8rem;
            color: var(--muted);
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            right: 0;
            left: 0;
            background: var(--card);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.5rem;
            padding: 0.5rem 0 max(0.5rem, env(safe-area-inset-bottom));
            z-index: 1000;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.3);
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            padding: 0.5rem;
            text-decoration: none;
            color: var(--muted);
            font-size: 0.75rem;
            cursor: pointer;
        }

        .nav-item.active {
            color: var(--accent);
        }

        .nav-icon {
            font-size: 1.5rem;
        }

        .refresh-btn {
            position: fixed;
            bottom: 100px;
            right: 1rem;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--accent);
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(58, 134, 255, 0.3);
            z-index: 50;
        }

        @media (max-width: 480px) {
            .action-buttons {
                grid-template-columns: 1fr;
            }

            .balance-value {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <h1>💰 نبضة التشفير</h1>
        <p class="header-subtitle">أهلاً بك <?php echo htmlspecialchars($user['full_name']); ?></p>
    </div>

    <div class="container">
        <div class="section">
            <div class="balance-card">
                <div class="balance-label">الرصيد الإجمالي</div>
                <div class="balance-value">$<?php echo number_format(array_sum(array_map(fn($w) => $w['balance'], $wallets)), 2); ?></div>
                <div class="balance-subtext">عملات متعددة • محمي بـ 2FA</div>
            </div>
        </div>

        <div class="section">
            <div class="action-buttons">
                <a href="#" class="action-btn" onclick="showAction('buy')">
                    <div class="action-btn-icon">📈</div>
                    <div class="action-btn-label">شراء</div>
                </a>
                <a href="#" class="action-btn" onclick="showAction('sell')">
                    <div class="action-btn-icon">📉</div>
                    <div class="action-btn-label">بيع</div>
                </a>
                <a href="#" class="action-btn" onclick="showAction('send')">
                    <div class="action-btn-icon">📤</div>
                    <div class="action-btn-label">إرسال</div>
                </a>
                <a href="reports.php" class="action-btn">
                    <div class="action-btn-icon">📊</div>
                    <div class="action-btn-label">تقارير</div>
                </a>
            </div>
        </div>

        <div class="section">
            <h3 class="section-title">محافظي</h3>
            <?php foreach ($wallets as $wallet): ?>
            <div class="wallet-item">
                <div class="wallet-header">
                    <div class="wallet-name"><?php echo htmlspecialchars($wallet['coin_symbol']); ?></div>
                    <div class="wallet-balance"><?php echo number_format($wallet['balance'], 8); ?></div>
                </div>
                <div class="wallet-type">
                    <?php echo $wallet['wallet_type'] === 'hot' ? '🔥 ساخنة' : '❄️ باردة'; ?> • 
                    <?php echo ucfirst($wallet['status']); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="section">
            <h3 class="section-title">آخر المعاملات</h3>
            <?php foreach ($recent_transactions as $tx): ?>
            <div class="transaction-item">
                <div class="transaction-info">
                    <h4><?php echo ucfirst($tx['transaction_type']); ?></h4>
                    <p><?php echo date('Y-m-d H:i', strtotime($tx['created_at'])); ?></p>
                </div>
                <div class="transaction-amount <?php echo $tx['transaction_type'] === 'buy' ? 'negative' : 'positive'; ?>">
                    <?php echo $tx['transaction_type'] === 'buy' ? '-' : '+'; ?>$<?php echo number_format($tx['from_amount'] ?? 0, 2); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <button class="refresh-btn" onclick="location.reload()">🔄</button>

    <nav class="bottom-nav">
        <a href="mobile.php" class="nav-item active">
            <div class="nav-icon">🏠</div>
            <span>الرئيسية</span>
        </a>
        <a href="dashboard.php" class="nav-item">
            <div class="nav-icon">💼</div>
            <span>المحافظ</span>
        </a>
        <a href="reports.php" class="nav-item">
            <div class="nav-icon">📊</div>
            <span>التقارير</span>
        </a>
        <a href="auth.php?action=logout" class="nav-item">
            <div class="nav-icon">🚪</div>
            <span>خروج</span>
        </a>
    </nav>

    <script>
        function showAction(action) {
            alert('سيتم تنفيذ: ' + action);
        }
    </script>
</body>
</html>
