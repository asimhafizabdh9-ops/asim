<?php
session_start();
require_once 'config.php';
require_once 'security.php';
requireAuth();

require_once 'classes/Wallet.php';
require_once 'classes/Withdrawal.php';
require_once 'classes/Transaction.php';

$walletClass = new Wallet($pdo);
$withdrawalClass = new Withdrawal($pdo);
$transactionClass = new Transaction($pdo);

$userId = $_SESSION['user_id'];
$wallets = $walletClass->getUserWallets($userId);
$withdrawals = $withdrawalClass->getUserWithdrawals($userId, 10);
$deposits = $withdrawalClass->getUserDeposits($userId, 10);
$transactions = $transactionClass->getUserTransactions($userId, 10);

$totalBalance = 0;
foreach ($wallets as $wallet) {
    $totalBalance += (float) $wallet['balance'];
}
$primaryWallet = null;
foreach ($wallets as $wallet) {
    if (!empty($wallet['is_primary'])) {
        $primaryWallet = $wallet;
        break;
    }
}

$payload = [
    'wallets' => $wallets,
    'withdrawals' => $withdrawals,
    'deposits' => $deposits,
    'transactions' => $transactions,
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المحافظ والإيداع والسحب</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0b0e11;
            --card: #13161c;
            --card-soft: rgba(255, 255, 255, 0.06);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #f0b90b;
            --accent-strong: #f8d12f;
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
            gap: clamp(2rem, 3vw, 2.75rem);
        }
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.35rem;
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
            gap: clamp(1rem, 2vw, 1.75rem);
            flex-wrap: wrap;
        }
        nav a {
            color: var(--muted);
            text-decoration: none;
            font-weight: 600;
            position: relative;
            padding-bottom: 0.35rem;
        }
        nav a::after {
            content: "";
            position: absolute;
            inset-inline: 0;
            bottom: 0;
            height: 3px;
            background: transparent;
            border-radius: 999px;
            transition: background 0.2s ease;
        }
        nav a:hover::after,
        nav a.active::after {
            background: var(--accent);
        }
        .actions {
            display: flex;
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
        .btn.solid:hover {
            box-shadow: 0 12px 26px rgba(240, 185, 11, 0.25);
        }
        .btn.ghost {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.08);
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
            padding: clamp(1.25rem, 3vw, 1.75rem);
            border: 1px solid var(--card-soft);
            display: grid;
            gap: 1rem;
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .card-header h2,
        .card h3 {
            font-size: 1.2rem;
            font-weight: 700;
        }
        .muted {
            color: var(--muted);
            font-size: 0.9rem;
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
            font-weight: 600;
            color: var(--muted);
            background: rgba(255, 255, 255, 0.03);
        }
        tbody tr:hover {
            background: rgba(255, 255, 255, 0.04);
        }
        form {
            display: grid;
            gap: 0.9rem;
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
            background: rgba(11, 14, 17, 0.8);
            color: var(--text);
            padding: 0.85rem 1rem;
            font: inherit;
        }
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        input:focus,
        select:focus,
        textarea:focus {
            outline: 2px solid var(--accent);
            outline-offset: 1px;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.9rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.08);
        }
        .badge.success {
            background: rgba(16, 185, 129, 0.18);
            color: var(--success);
        }
        .badge.warning {
            background: rgba(240, 185, 11, 0.18);
            color: var(--accent);
        }
        .badge.danger {
            background: rgba(239, 68, 68, 0.18);
            color: var(--danger);
        }
        .status {
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status.pending {
            color: var(--accent);
        }
        .status.confirmed {
            color: var(--success);
        }
        .status.failed {
            color: var(--danger);
        }
        .flex {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .history-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
        }
        .message {
            margin-top: 0.5rem;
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
            <span>◇</span>
            <div>لوحة المحافظ</div>
        </div>
        <nav>
            <a href="index.php">الرئيسية</a>
            <a href="trading.php">التداول الفوري</a>
            <a href="wallets.php" class="active">المحافظ</a>
            <a href="p2p.php">التداول P2P</a>
            <a href="services.php">المدفوعات والخدمات</a>
        </nav>
        <div class="actions">
            <a class="btn ghost" href="dashboard.php">لوحة المستخدم</a>
            <a class="btn solid" href="auth.php?action=logout" id="logout-btn">تسجيل الخروج</a>
        </div>
    </header>
    <main>
        <section class="grid">
            <article class="card">
                <div class="card-header">
                    <h2>إجمالي الأرصدة</h2>
                    <span class="badge">عدد المحافظ: <?php echo count($wallets); ?></span>
                </div>
                <div style="font-size: 2.1rem; font-weight: 700;"><?php echo number_format($totalBalance, 4); ?></div>
                <div class="muted">القيمة الكلية لكل المحافظ بجميع الأصول</div>
            </article>
            <article class="card">
                <div class="card-header">
                    <h2>المحفظة الرئيسية</h2>
                    <span class="badge success">نشطة</span>
                </div>
                <div><?php echo $primaryWallet ? $primaryWallet['coin_symbol'] : 'لم يتم التحديد'; ?></div>
                <div class="muted">الرصيد: <?php echo $primaryWallet ? number_format($primaryWallet['balance'], 6) : '0.000000'; ?></div>
            </article>
            <article class="card">
                <div class="card-header">
                    <h2>أحدث سحب</h2>
                </div>
                <?php if ($withdrawals): ?>
                <div style="font-size: 1.1rem; font-weight: 600;"><?php echo $withdrawals[0]['coin_symbol']; ?> • <?php echo number_format($withdrawals[0]['amount'], 6); ?></div>
                <div class="status <?php echo $withdrawals[0]['status']; ?>">الحالة: <?php echo $withdrawals[0]['status']; ?></div>
                <div class="muted">المرجع: <?php echo $withdrawals[0]['reference_code']; ?></div>
                <?php else: ?>
                <div class="muted">لا يوجد سجلات</div>
                <?php endif; ?>
            </article>
            <article class="card">
                <div class="card-header">
                    <h2>أحدث إيداع</h2>
                </div>
                <?php if ($deposits): ?>
                <div style="font-size: 1.1rem; font-weight: 600;"><?php echo $deposits[0]['coin_symbol']; ?> • <?php echo number_format($deposits[0]['amount'], 6); ?></div>
                <div class="status <?php echo $deposits[0]['status']; ?>">الحالة: <?php echo $deposits[0]['status']; ?></div>
                <div class="muted">المرجع: <?php echo $deposits[0]['reference_code']; ?></div>
                <?php else: ?>
                <div class="muted">لا يوجد سجلات</div>
                <?php endif; ?>
            </article>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>قائمة المحافظ</h2>
                <div class="flex">
                    <button class="btn ghost" id="refresh-wallets">تحديث</button>
                    <button class="btn solid" data-action="open-create">إنشاء محفظة جديدة</button>
                </div>
            </div>
            <div class="muted">تابع محافظك النشطة، أرصدتك، والمحافظ المحجوزة للتداول أو التحويلات</div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>العملة</th>
                            <th>الرصيد المتاح</th>
                            <th>الرصيد المحجوز</th>
                            <th>الإجمالي</th>
                            <th>النوع</th>
                            <th>الحالة</th>
                            <th>العنوان</th>
                        </tr>
                    </thead>
                    <tbody id="wallet-table"></tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>إجراءات فورية</h2>
            </div>
            <div class="history-grid">
                <article class="card">
                    <h3>إنشاء محفظة</h3>
                    <form id="create-wallet-form">
                        <div>
                            <label for="create-coin">رمز العملة</label>
                            <input id="create-coin" name="coin_symbol" placeholder="مثال: BTC" required>
                        </div>
                        <div>
                            <label for="create-type">نوع المحفظة</label>
                            <select id="create-type" name="wallet_type">
                                <option value="hot">ساخنة (للتداول)</option>
                                <option value="cold">باردة (تخزين)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn solid">إنشاء</button>
                        <div class="message" id="create-wallet-message"></div>
                    </form>
                </article>
                <article class="card">
                    <h3>تحويل داخلي</h3>
                    <form id="transfer-form">
                        <div>
                            <label for="transfer-from">من المحفظة</label>
                            <select id="transfer-from" name="from_wallet_id" required></select>
                        </div>
                        <div>
                            <label for="transfer-to">إلى المحفظة</label>
                            <select id="transfer-to" name="to_wallet_id" required></select>
                        </div>
                        <div>
                            <label for="transfer-amount">المبلغ</label>
                            <input type="number" id="transfer-amount" name="amount" step="0.00000001" min="0" required>
                        </div>
                        <div>
                            <label for="transfer-fee">الرسوم</label>
                            <input type="number" id="transfer-fee" name="fee" step="0.00000001" min="0" value="0">
                        </div>
                        <button type="submit" class="btn solid">تنفيذ التحويل</button>
                        <div class="message" id="transfer-message"></div>
                    </form>
                </article>
                <article class="card">
                    <h3>طلب سحب</h3>
                    <form id="withdraw-form">
                        <div>
                            <label for="withdraw-wallet">المحفظة</label>
                            <select id="withdraw-wallet" name="wallet_id" required></select>
                        </div>
                        <div>
                            <label for="withdraw-amount">المبلغ</label>
                            <input type="number" id="withdraw-amount" name="amount" step="0.00000001" min="0" required>
                        </div>
                        <div>
                            <label for="withdraw-address">عنوان السحب</label>
                            <textarea id="withdraw-address" name="to_address" placeholder="أدخل عنوان الاستلام" required></textarea>
                        </div>
                        <button type="submit" class="btn solid">إرسال الطلب</button>
                        <div class="message" id="withdraw-message"></div>
                    </form>
                </article>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>السجلات الحديثة</h2>
                <div class="flex">
                    <button class="btn ghost" id="refresh-history">تحديث</button>
                </div>
            </div>
            <div class="history-grid">
                <article class="card">
                    <h3>عمليات السحب</h3>
                    <div id="withdrawals-list" class="muted"></div>
                </article>
                <article class="card">
                    <h3>عمليات الإيداع</h3>
                    <div id="deposits-list" class="muted"></div>
                </article>
                <article class="card">
                    <h3>المعاملات الأخيرة</h3>
                    <div id="transactions-list" class="muted"></div>
                </article>
            </div>
        </section>
    </main>

    <script id="wallet-data" type="application/json"><?php echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
    <script>
        const payload = JSON.parse(document.getElementById("wallet-data").textContent);
        const walletTable = document.getElementById("wallet-table");
        const withdrawalsList = document.getElementById("withdrawals-list");
        const depositsList = document.getElementById("deposits-list");
        const transactionsList = document.getElementById("transactions-list");
        const walletSelects = [document.getElementById("transfer-from"), document.getElementById("transfer-to"), document.getElementById("withdraw-wallet")];
        const createWalletForm = document.getElementById("create-wallet-form");
        const transferForm = document.getElementById("transfer-form");
        const withdrawForm = document.getElementById("withdraw-form");
        const refreshWalletsBtn = document.getElementById("refresh-wallets");
        const refreshHistoryBtn = document.getElementById("refresh-history");
        const logoutBtn = document.getElementById("logout-btn");

        const formatNumber = (value, decimals = 6) => Number(value ?? 0).toFixed(decimals);
        const shorten = (value) => value && value.length > 18 ? `${value.slice(0, 8)}...${value.slice(-6)}` : value || "--";

        const renderWallets = (wallets) => {
            if (!wallets || !wallets.length) {
                walletTable.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 2rem;" class="muted">لا توجد محافظ حتى الآن</td></tr>';
                return;
            }
            walletTable.innerHTML = wallets.map((wallet) => `
                <tr>
                    <td>${wallet.coin_symbol}</td>
                    <td>${formatNumber(wallet.balance - wallet.reserved_balance)}</td>
                    <td>${formatNumber(wallet.reserved_balance)}</td>
                    <td>${formatNumber(wallet.balance)}</td>
                    <td>${wallet.wallet_type === 'hot' ? 'ساخنة' : 'باردة'}</td>
                    <td><span class="status ${wallet.status}">${wallet.status}</span></td>
                    <td title="${wallet.wallet_address ?? ''}">${shorten(wallet.wallet_address ?? '')}</td>
                </tr>
            `).join("");
        };

        const renderSelects = (wallets) => {
            walletSelects.forEach((select) => {
                if (!select) return;
                select.innerHTML = wallets.map((wallet) => `
                    <option value="${wallet.id}">${wallet.coin_symbol} • ${wallet.wallet_type === 'hot' ? 'ساخنة' : 'باردة'} • ${formatNumber(wallet.balance)}</option>
                `).join("");
            });
        };

        const renderHistory = (history, element, type) => {
            if (!history || !history.length) {
                element.innerHTML = '<div class="muted">لا توجد بيانات</div>';
                return;
            }
            element.innerHTML = history.map((item) => {
                if (type === 'withdrawal') {
                    return `
                        <div style="padding: 0.6rem 0; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                            <div style="font-weight: 600;">${item.coin_symbol} • ${formatNumber(item.amount)}</div>
                            <div class="muted">${item.reference_code}</div>
                            <div class="status ${item.status}">الحالة: ${item.status}</div>
                        </div>
                    `;
                }
                if (type === 'deposit') {
                    return `
                        <div style="padding: 0.6rem 0; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                            <div style="font-weight: 600;">${item.coin_symbol} • ${formatNumber(item.amount)}</div>
                            <div class="muted">${item.tx_hash ?? 'بدون'} • ${item.status}</div>
                        </div>
                    `;
                }
                return `
                    <div style="padding: 0.6rem 0; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                        <div style="font-weight: 600;">${item.transaction_type} • ${formatNumber(item.from_amount ?? item.to_amount)}</div>
                        <div class="muted">${item.reference_code ?? '--'}</div>
                        <div class="status ${item.status}">الحالة: ${item.status}</div>
                    </div>
                `;
            }).join("");
        };

        const serializeForm = (form) => {
            const data = new FormData(form);
            const result = {};
            for (const [key, value] of data.entries()) {
                result[key] = value;
            }
            return result;
        };

        const handleResponse = async (response) => {
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message ?? 'حدث خطأ');
            }
            return data;
        };

        createWalletForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const message = document.getElementById('create-wallet-message');
            message.textContent = '';
            try {
                const body = serializeForm(createWalletForm);
                const res = await fetch('api_wallet.php?action=create', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(body)
                });
                const data = await handleResponse(res);
                message.textContent = data.message;
                message.className = 'message success';
                refreshWallets();
                createWalletForm.reset();
            } catch (error) {
                message.textContent = error.message;
                message.className = 'message error';
            }
        });

        transferForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const message = document.getElementById('transfer-message');
            message.textContent = '';
            const body = serializeForm(transferForm);
            body.amount = Number(body.amount);
            body.fee = Number(body.fee ?? 0);
            try {
                const res = await fetch('api_wallet.php?action=transfer', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(body)
                });
                const data = await handleResponse(res);
                message.textContent = data.message;
                message.className = 'message success';
                refreshWallets();
                refreshHistory();
                transferForm.reset();
            } catch (error) {
                message.textContent = error.message;
                message.className = 'message error';
            }
        });

        withdrawForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const message = document.getElementById('withdraw-message');
            message.textContent = '';
            const body = serializeForm(withdrawForm);
            body.amount = Number(body.amount);
            try {
                const res = await fetch('api_withdrawal.php?action=request', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(body)
                });
                const data = await handleResponse(res);
                message.textContent = data.message;
                message.className = 'message success';
                refreshWallets();
                refreshHistory();
                withdrawForm.reset();
            } catch (error) {
                message.textContent = error.message;
                message.className = 'message error';
            }
        });

        const refreshWallets = async () => {
            try {
                const res = await fetch('api_wallet.php?action=list');
                const data = await handleResponse(res);
                renderWallets(data.wallets);
                renderSelects(data.wallets);
            } catch (error) {
                console.error(error);
            }
        };

        const refreshHistory = async () => {
            try {
                const [withdrawRes, depositRes, txRes] = await Promise.all([
                    fetch('api_withdrawal.php?action=history'),
                    fetch('api_withdrawal.php?action=deposits-history'),
                    fetch('api_transaction.php?action=history')
                ]);
                const withdrawData = await handleResponse(withdrawRes);
                const depositData = await handleResponse(depositRes);
                const txData = await handleResponse(txRes);
                renderHistory(withdrawData.withdrawals, withdrawalsList, 'withdrawal');
                renderHistory(depositData.deposits, depositsList, 'deposit');
                renderHistory(txData.transactions, transactionsList, 'transaction');
            } catch (error) {
                console.error(error);
            }
        };

        refreshWalletsBtn.addEventListener('click', refreshWallets);
        refreshHistoryBtn.addEventListener('click', refreshHistory);

        logoutBtn.addEventListener('click', async (event) => {
            event.preventDefault();
            await fetch('auth.php?action=logout');
            window.location.href = 'login.php';
        });

        renderWallets(payload.wallets ?? []);
        renderSelects(payload.wallets ?? []);
        renderHistory(payload.withdrawals ?? [], withdrawalsList, 'withdrawal');
        renderHistory(payload.deposits ?? [], depositsList, 'deposit');
        renderHistory(payload.transactions ?? [], transactionsList, 'transaction');
    </script>
</body>
</html>
