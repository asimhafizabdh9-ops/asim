<?php
session_start();
require_once 'config.php';
require_once 'security.php';
requireAuth();

require_once 'classes/Wallet.php';
require_once 'classes/Transaction.php';
require_once 'classes/Withdrawal.php';

$walletClass = new Wallet($pdo);
$transactionClass = new Transaction($pdo);
$withdrawalClass = new Withdrawal($pdo);

$userId = $_SESSION['user_id'];
$wallets = $walletClass->getUserWallets($userId);
$transactions = $transactionClass->getUserTransactions($userId, 20);
$withdrawals = $withdrawalClass->getUserWithdrawals($userId, 10);

$totalBalance = 0;
foreach ($wallets as $wallet) {
    $totalBalance += (float) $wallet['balance'];
}

$confirmedPayments = 0;
foreach ($transactions as $transaction) {
    if (($transaction['status'] ?? '') === 'confirmed') {
        $confirmedPayments++;
    }
}

$pendingWithdrawals = 0;
foreach ($withdrawals as $withdrawal) {
    if (($withdrawal['status'] ?? '') === 'pending') {
        $pendingWithdrawals++;
    }
}

$payload = [
    'wallets' => $wallets,
    'transactions' => $transactions,
    'withdrawals' => $withdrawals,
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مركز المدفوعات والخدمات</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #090c10;
            --layer: rgba(255, 255, 255, 0.05);
            --card: #11161d;
            --card-strong: linear-gradient(145deg, rgba(240, 185, 11, 0.16), rgba(14, 203, 129, 0.14));
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #f0b90b;
            --accent-strong: #fde047;
            --success: #10b981;
            --danger: #ef4444;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Cairo", sans-serif;
            background: radial-gradient(circle at top, rgba(240, 185, 11, 0.18), transparent 45%), var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: clamp(1.5rem, 3vw, 2.5rem);
            display: grid;
            gap: clamp(2rem, 3vw, 2.8rem);
        }
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.4rem;
            font-weight: 700;
        }
        .logo span {
            display: inline-flex;
            width: 44px;
            height: 44px;
            border-radius: 16px;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--accent), var(--accent-strong));
            color: #050505;
        }
        nav {
            display: flex;
            align-items: center;
            gap: clamp(1rem, 2vw, 1.8rem);
            flex-wrap: wrap;
        }
        nav a {
            color: var(--muted);
            text-decoration: none;
            font-weight: 600;
            padding-bottom: 0.35rem;
            position: relative;
        }
        nav a::after {
            content: "";
            position: absolute;
            inset-inline: 0;
            bottom: 0;
            height: 3px;
            border-radius: 999px;
            background: transparent;
            transition: background 0.2s ease;
        }
        nav a:hover::after,
        nav a.active::after {
            background: var(--accent);
        }
        .actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.65rem 1.4rem;
            border-radius: 999px;
            border: 1px solid transparent;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            text-decoration: none;
        }
        .btn:hover {
            transform: translateY(-1px);
        }
        .btn.solid {
            background: var(--accent);
            color: #050505;
        }
        .btn.ghost {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
            color: var(--text);
        }
        main {
            display: grid;
            gap: clamp(1.75rem, 3vw, 2.5rem);
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
        }
        .card {
            background: var(--card);
            border-radius: 24px;
            padding: clamp(1.25rem, 3vw, 1.8rem);
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: grid;
            gap: 1rem;
        }
        .card.accent {
            background: var(--card-strong);
        }
        h1 {
            font-size: clamp(2rem, 4vw, 2.5rem);
        }
        h2 {
            font-size: 1.4rem;
            font-weight: 700;
        }
        h3 {
            font-size: 1.1rem;
            font-weight: 600;
        }
        .muted {
            color: var(--muted);
            font-size: 0.9rem;
        }
        label {
            font-size: 0.9rem;
            color: var(--muted);
        }
        input,
        select,
        textarea {
            width: 100%;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(9, 12, 16, 0.85);
            color: var(--text);
            padding: 0.85rem 1rem;
            font: inherit;
        }
        textarea {
            min-height: 110px;
            resize: vertical;
        }
        input:focus,
        select:focus,
        textarea:focus {
            outline: 2px solid var(--accent);
            outline-offset: 1px;
        }
        form {
            display: grid;
            gap: 1rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 18px;
            overflow: hidden;
        }
        th, td {
            padding: 0.85rem;
            text-align: right;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.9rem;
        }
        th {
            color: var(--muted);
            background: rgba(255, 255, 255, 0.04);
            font-weight: 600;
        }
        tbody tr:hover {
            background: rgba(255, 255, 255, 0.04);
        }
        .message {
            font-size: 0.9rem;
        }
        .message.success {
            color: var(--success);
        }
        .message.error {
            color: var(--danger);
        }
        @media (max-width: 768px) {
            header {
                justify-content: center;
            }
            nav {
                justify-content: center;
            }
            .actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <span>✦</span>
            <div>مركز المدفوعات</div>
        </div>
        <nav>
            <a href="index.php">الرئيسية</a>
            <a href="trading.php">التداول الفوري</a>
            <a href="wallets.php">المحافظ</a>
            <a href="p2p.php">P2P</a>
            <a href="services.php" class="active">الخدمات</a>
        </nav>
        <div class="actions">
            <a class="btn ghost" href="wallets.php">إدارة المحافظ</a>
            <a class="btn solid" href="auth.php?action=logout" id="logout">تسجيل الخروج</a>
        </div>
    </header>
    <main>
        <section class="card accent">
            <div>
                <h1>ادفع، حوّل، وفعّل خدماتك الرقمية بثقة</h1>
                <div class="muted">منصة موحدة لإدارة المدفوعات، الاشتراكات، والتحويلات الذكية المرتبطة بمحافظك الرقمية</div>
            </div>
            <div class="grid">
                <article class="card">
                    <div class="muted">إجمالي الرصيد المتاح</div>
                    <div style="font-size: 2rem; font-weight: 700;"><?php echo number_format($totalBalance, 4); ?></div>
                </article>
                <article class="card">
                    <div class="muted">المدفوعات المؤكدة</div>
                    <div style="font-size: 2rem; font-weight: 700;"><?php echo $confirmedPayments; ?></div>
                </article>
                <article class="card">
                    <div class="muted">طلبات السحب المعلقة</div>
                    <div style="font-size: 2rem; font-weight: 700;"><?php echo $pendingWithdrawals; ?></div>
                </article>
            </div>
        </section>

        <section class="card">
            <div>
                <h2>مدفوعات فورية</h2>
                <div class="muted">أرسل المدفوعات إلى مزودي الخدمة مع حماية الضمان وشفافية التتبع</div>
            </div>
            <form id="payment-form">
                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                    <div>
                        <label for="payment-wallet">المحفظة</label>
                        <select id="payment-wallet" name="wallet_id" required>
                            <?php foreach ($wallets as $wallet): ?>
                            <option value="<?php echo $wallet['id']; ?>"><?php echo $wallet['coin_symbol']; ?> • <?php echo number_format($wallet['balance'], 6); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="payment-amount">المبلغ</label>
                        <input type="number" id="payment-amount" name="amount" step="0.00000001" min="0" required>
                    </div>
                    <div>
                        <label for="payment-reference">الجهة المستفيدة</label>
                        <input id="payment-reference" name="reference" placeholder="مثال: شركة الكهرباء" required>
                    </div>
                </div>
                <div>
                    <label for="payment-address">عنوان الدفع أو تفاصيل التحويل</label>
                    <textarea id="payment-address" name="to_address" placeholder="أدخل تفاصيل الحساب أو العنوان الرقمي"></textarea>
                </div>
                <button type="submit" class="btn solid" style="width: fit-content;">تنفيذ الدفع</button>
                <div class="message" id="payment-message"></div>
            </form>
        </section>

        <section class="card">
            <div>
                <h2>تحويل العملات للخدمات</h2>
                <div class="muted">حوّل بين الأصول الرقمية لدفع الاشتراكات أو إعادة التوازن بين محافظك</div>
            </div>
            <form id="conversion-form">
                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div>
                        <label for="convert-from">من</label>
                        <select id="convert-from" name="from_coin" required>
                            <?php foreach ($wallets as $wallet): ?>
                            <option value="<?php echo $wallet['coin_symbol']; ?>"><?php echo $wallet['coin_symbol']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="convert-to">إلى</label>
                        <select id="convert-to" name="to_coin" required>
                            <option value="USDT">USDT</option>
                            <option value="USD">USD</option>
                            <option value="EUR">EUR</option>
                        </select>
                    </div>
                    <div>
                        <label for="convert-amount">المبلغ</label>
                        <input type="number" id="convert-amount" name="amount" step="0.00000001" min="0" required>
                    </div>
                    <div>
                        <label for="convert-rate">سعر الصرف</label>
                        <input type="number" id="convert-rate" name="exchange_rate" step="0.0001" min="0" required>
                    </div>
                </div>
                <button type="submit" class="btn solid" style="width: fit-content;">تنفيذ التحويل</button>
                <div class="message" id="convert-message"></div>
            </form>
        </section>

        <section class="card">
            <div>
                <h2>السجلات الحديثة</h2>
                <div class="muted">تابع المدفوعات، التحويلات، والسحوبات لإدارة مالية دقيقة</div>
            </div>
            <div style="display: grid; gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
                <article class="card">
                    <h3>عمليات السحب</h3>
                    <div id="withdrawal-history" class="muted"></div>
                </article>
                <article class="card">
                    <h3>المعاملات الأخيرة</h3>
                    <div id="transaction-history" class="muted"></div>
                </article>
                <article class="card">
                    <h3>خدمات مقترحة</h3>
                    <ul style="list-style: none; display: grid; gap: 0.75rem;">
                        <li>حسابات فرعية للمدفوعات الدورية</li>
                        <li>سداد فواتير حكومية بنقرة واحدة</li>
                        <li>خطط ادخار تلقائي مرتبطة بعوائد يومية</li>
                        <li>كاش باك على المدفوعات باستخدام الرمز الخاص</li>
                    </ul>
                </article>
            </div>
        </section>
    </main>

    <script id="services-data" type="application/json"><?php echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
    <script>
        const payload = JSON.parse(document.getElementById('services-data').textContent);
        const paymentForm = document.getElementById('payment-form');
        const convertForm = document.getElementById('conversion-form');
        const paymentMessage = document.getElementById('payment-message');
        const convertMessage = document.getElementById('convert-message');
        const withdrawalHistory = document.getElementById('withdrawal-history');
        const transactionHistory = document.getElementById('transaction-history');
        const logoutBtn = document.getElementById('logout');

        const formatNumber = (value, decimals = 4) => Number(value ?? 0).toFixed(decimals);
        const formatDate = (value) => value ? new Intl.DateTimeFormat('ar-SA', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '--';

        const renderHistory = () => {
            const withdrawals = payload.withdrawals ?? [];
            const transactions = payload.transactions ?? [];
            if (!withdrawals.length) {
                withdrawalHistory.innerHTML = '<div class="muted">لا توجد سجلات سحب</div>';
            } else {
                withdrawalHistory.innerHTML = withdrawals.map((item) => `
                    <div style="padding: 0.6rem 0; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                        <div style="font-weight: 600;">${item.coin_symbol} • ${formatNumber(item.amount)}</div>
                        <div class="muted">${item.reference_code ?? '--'}</div>
                        <div class="${item.status === 'pending' ? 'message' : 'muted'}">${item.status}</div>
                    </div>
                `).join('');
            }
            if (!transactions.length) {
                transactionHistory.innerHTML = '<div class="muted">لا توجد معاملات حديثة</div>';
            } else {
                transactionHistory.innerHTML = transactions.map((item) => `
                    <div style="padding: 0.6rem 0; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                        <div style="font-weight: 600;">${item.transaction_type} • ${formatNumber(item.from_amount ?? item.to_amount)}</div>
                        <div class="muted">${formatDate(item.created_at)}</div>
                        <div class="muted">${item.status}</div>
                    </div>
                `).join('');
            }
        };

        const serializeForm = (form) => {
            const formData = new FormData(form);
            const result = {};
            for (const [key, value] of formData.entries()) {
                result[key] = value;
            }
            return result;
        };

        paymentForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            paymentMessage.textContent = '';
            const body = serializeForm(paymentForm);
            body.amount = Number(body.amount);
            body.to_address = body.to_address || body.reference;
            try {
                const res = await fetch('api_withdrawal.php?action=request', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(body)
                });
                const data = await res.json();
                if (!data.success) {
                    throw new Error(data.message);
                }
                paymentMessage.textContent = data.message;
                paymentMessage.className = 'message success';
                paymentForm.reset();
            } catch (error) {
                paymentMessage.textContent = error.message;
                paymentMessage.className = 'message error';
            }
        });

        convertForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            convertMessage.textContent = '';
            const body = serializeForm(convertForm);
            body.amount = Number(body.amount);
            body.exchange_rate = Number(body.exchange_rate);
            try {
                const res = await fetch('api_transaction.php?action=convert', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(body)
                });
                const data = await res.json();
                if (!data.success) {
                    throw new Error(data.message);
                }
                convertMessage.textContent = data.message;
                convertMessage.className = 'message success';
                convertForm.reset();
            } catch (error) {
                convertMessage.textContent = error.message;
                convertMessage.className = 'message error';
            }
        });

        logoutBtn.addEventListener('click', async (event) => {
            event.preventDefault();
            await fetch('auth.php?action=logout');
            window.location.href = 'login.php';
        });

        renderHistory();
    </script>
</body>
</html>
