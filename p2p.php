<?php
session_start();
require_once 'config.php';
require_once 'security.php';
requireAuth();

require_once 'classes/OrderBook.php';
require_once 'classes/TradingEngine.php';

$orderBook = new OrderBook($pdo);
$engine = new TradingEngine($pdo);

$pairs = $orderBook->getTradingPairs();
$selectedPair = $_GET['pair'] ?? ($pairs[0]['pair'] ?? 'BTC/USD');
if (strpos($selectedPair, '/') === false) {
    $selectedPair .= '/USD';
}
list($baseCoin, $quoteCoin) = explode('/', $selectedPair);

$orderBookData = $orderBook->getOrderBook($baseCoin, $quoteCoin, 25);
$marketData = $orderBook->getMarketData($baseCoin, $quoteCoin);
$userOrders = $orderBook->getUserOrders($_SESSION['user_id'], $baseCoin, $quoteCoin, null, 25);
$recentTrades = $engine->getTrades($baseCoin, $quoteCoin, 25);

$payload = [
    'pair' => $selectedPair,
    'orderbook' => $orderBookData,
    'market' => $marketData,
    'userOrders' => $userOrders,
    'recentTrades' => $recentTrades,
    'pairs' => $pairs,
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سوق التداول P2P</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0b0e11;
            --card: #13161c;
            --layer: rgba(255, 255, 255, 0.05);
            --text: #f8fafc;
            --muted: #9ca3af;
            --accent: #f0b90b;
            --accent-soft: rgba(240, 185, 11, 0.15);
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
            background: linear-gradient(160deg, rgba(240, 185, 11, 0.08), rgba(15, 18, 24, 0.94)), var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: clamp(1.5rem, 4vw, 2.75rem);
            display: grid;
            gap: clamp(2rem, 3vw, 2.5rem);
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
            background: linear-gradient(135deg, var(--accent), #ffde3c);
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
        }
        .btn.ghost {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.08);
            color: var(--text);
        }
        .btn.solid {
            background: var(--accent);
            color: #050505;
        }
        .btn:hover {
            transform: translateY(-1px);
        }
        main {
            display: grid;
            gap: clamp(1.75rem, 3vw, 2.5rem);
        }
        .card {
            background: var(--card);
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            padding: clamp(1.25rem, 3vw, 1.9rem);
            display: grid;
            gap: 1.2rem;
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        h1 {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
        }
        h2 {
            font-size: 1.35rem;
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
        select,
        input {
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(15, 18, 24, 0.85);
            color: var(--text);
            padding: 0.75rem 1rem;
            font: inherit;
            width: 100%;
        }
        input:focus,
        select:focus {
            outline: 2px solid var(--accent);
            outline-offset: 1px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 18px;
            overflow: hidden;
        }
        th, td {
            padding: 0.8rem;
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
            background: rgba(240, 185, 11, 0.05);
        }
        .order-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
        }
        .order-card {
            background: rgba(15, 18, 24, 0.8);
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            padding: 1rem;
            display: grid;
            gap: 0.6rem;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.08);
        }
        .badge.buy {
            background: rgba(16, 185, 129, 0.18);
            color: var(--success);
        }
        .badge.sell {
            background: rgba(239, 68, 68, 0.18);
            color: var(--danger);
        }
        .status {
            font-weight: 600;
            font-size: 0.9rem;
        }
        .status.pending {
            color: var(--accent);
        }
        .status.filled {
            color: var(--success);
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
        form {
            display: grid;
            gap: 0.75rem;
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
            <span>◎</span>
            <div>سوق P2P</div>
        </div>
        <nav>
            <a href="index.php">الرئيسية</a>
            <a href="trading.php">التداول الفوري</a>
            <a href="wallets.php">المحافظ</a>
            <a href="p2p.php" class="active">P2P</a>
            <a href="services.php">الخدمات</a>
        </nav>
        <div class="actions">
            <a class="btn ghost" href="wallets.php">إدارة المحافظ</a>
            <a class="btn solid" href="auth.php?action=logout" id="logout">تسجيل الخروج</a>
        </div>
    </header>
    <main>
        <section class="card">
            <div class="card-header">
                <div>
                    <h1>تداول مباشر بين المستخدمين</h1>
                    <div class="muted">اختر الزوج، استعرض العروض، وأنشئ عرضك الخاص مع حماية الضمان الداخلي</div>
                </div>
                <div style="min-width: 220px;">
                    <label for="pair-select" class="muted">زوج التداول</label>
                    <select id="pair-select">
                        <?php foreach ($pairs as $pair): ?>
                        <option value="<?php echo $pair['pair']; ?>" <?php echo $pair['pair'] === $selectedPair ? 'selected' : ''; ?>><?php echo $pair['pair']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="order-grid">
                <div class="order-card">
                    <div class="badge">السعر الحالي</div>
                    <div style="font-size: 1.6rem; font-weight: 700;"><?php echo number_format($marketData['last_price'] ?? 0, 2); ?> <?php echo $quoteCoin; ?></div>
                    <div class="muted">أفضل عرض بيع: <?php echo number_format($marketData['ask'] ?? 0, 2); ?></div>
                    <div class="muted">أفضل عرض شراء: <?php echo number_format($marketData['bid'] ?? 0, 2); ?></div>
                </div>
                <div class="order-card">
                    <div class="badge buy">حجم التداول 24س</div>
                    <div style="font-size: 1.6rem; font-weight: 700;"><?php echo number_format($marketData['volume_24h'] ?? 0, 4); ?> <?php echo $baseCoin; ?></div>
                    <div class="muted">قيمة التداولات المنفذة بين المستخدمين خلال 24 ساعة</div>
                </div>
                <div class="order-card">
                    <div class="badge sell">الطلبات المفتوحة</div>
                    <div style="font-size: 1.6rem; font-weight: 700;"><?php echo count($orderBookData['bids']) + count($orderBookData['asks']); ?></div>
                    <div class="muted">عدد عروض الشراء والبيع المتاحة للتنفيذ</div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>دفتر الأوامر</h2>
                <div class="muted">اختر أفضل عرض يناسبك، أو أنشئ عرضًا جديدًا بالمبلغ والسعر المفضل</div>
            </div>
            <div style="display: grid; gap: 1.5rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                    <article class="card" style="background: rgba(16, 185, 129, 0.08);">
                        <h3>عروض شراء</h3>
                        <div style="max-height: 320px; overflow-y: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>السعر</th>
                                        <th>الكمية</th>
                                        <th>الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody id="buy-orders"></tbody>
                            </table>
                        </div>
                    </article>
                    <article class="card" style="background: rgba(239, 68, 68, 0.08);">
                        <h3>عروض بيع</h3>
                        <div style="max-height: 320px; overflow-y: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>السعر</th>
                                        <th>الكمية</th>
                                        <th>الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody id="sell-orders"></tbody>
                            </table>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>إنشاء عرض جديد</h2>
                <div class="muted">حدد نوع العرض والسعر المناسب لك، وسيظهر في دفتر الأوامر فورًا</div>
            </div>
            <form id="create-order-form">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem;">
                    <div>
                        <label class="muted">نوع العرض</label>
                        <select name="type" id="order-type" required>
                            <option value="buy">شراء</option>
                            <option value="sell">بيع</option>
                        </select>
                    </div>
                    <div>
                        <label class="muted">السعر</label>
                        <input type="number" name="price" id="order-price" step="0.0001" min="0" required>
                    </div>
                    <div>
                        <label class="muted">الكمية (<?php echo $baseCoin; ?>)</label>
                        <input type="number" name="amount" id="order-amount" step="0.0001" min="0" required>
                    </div>
                </div>
                <div>
                    <label class="muted">الملاحظة للمقابل</label>
                    <input type="text" name="note" id="order-note" placeholder="مثال: تحويل بنكي، مدى، أو نقدي" maxlength="120">
                </div>
                <input type="hidden" name="base_coin" value="<?php echo $baseCoin; ?>">
                <input type="hidden" name="quote_coin" value="<?php echo $quoteCoin; ?>">
                <button type="submit" class="btn solid" style="width: fit-content;">نشر العرض</button>
                <div class="message" id="create-order-message"></div>
            </form>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>عروضي الحالية</h2>
                <div class="muted">يمكنك متابعة حالة عروضك، أو إلغاؤها عند الحاجة</div>
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>النوع</th>
                            <th>السعر</th>
                            <th>الكمية الأصلية</th>
                            <th>الكمية المنفذة</th>
                            <th>الحالة</th>
                            <th>تاريخ الإنشاء</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="my-orders"></tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>آخر الصفقات المنفذة</h2>
                <div class="muted">توفر هذه القائمة شفافية حول الأسعار والكمية المتبادلة حديثًا</div>
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>السعر</th>
                            <th>الكمية</th>
                            <th>القيمة</th>
                            <th>الوقت</th>
                        </tr>
                    </thead>
                    <tbody id="recent-trades"></tbody>
                </table>
            </div>
        </section>
    </main>

    <script id="p2p-data" type="application/json"><?php echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
    <script>
        const payload = JSON.parse(document.getElementById("p2p-data").textContent);
        const pairSelect = document.getElementById("pair-select");
        const buyOrdersEl = document.getElementById("buy-orders");
        const sellOrdersEl = document.getElementById("sell-orders");
        const myOrdersEl = document.getElementById("my-orders");
        const tradesEl = document.getElementById("recent-trades");
        const createOrderForm = document.getElementById("create-order-form");
        const createOrderMessage = document.getElementById("create-order-message");
        const logoutBtn = document.getElementById("logout");

        const formatNumber = (value, decimals = 4) => Number(value ?? 0).toFixed(decimals);
        const formatDate = (value) => value ? new Intl.DateTimeFormat('ar-SA', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '--';

        const renderOrderRows = (orders, container, type) => {
            if (!orders || !orders.length) {
                container.innerHTML = `<tr><td colspan="3" class="muted" style="text-align:center; padding: 1.5rem;">لا توجد عروض ${type === 'buy' ? 'شراء' : 'بيع'} حالياً</td></tr>`;
                return;
            }
            container.innerHTML = orders.map((order) => {
                const price = Number(order.price ?? 0);
                const amount = Number(order.total_amount ?? order.remaining_amount ?? 0);
                return `
                    <tr>
                        <td>${formatNumber(price)}</td>
                        <td>${formatNumber(amount)}</td>
                        <td>${formatNumber(price * amount)}</td>
                    </tr>
                `;
            }).join("");
        };

        const renderMyOrders = (orders) => {
            if (!orders || !orders.length) {
                myOrdersEl.innerHTML = '<tr><td colspan="7" class="muted" style="text-align:center; padding: 1.5rem;">لا توجد أوامر مفتوحة</td></tr>';
                return;
            }
            myOrdersEl.innerHTML = orders.map((order) => `
                <tr>
                    <td>${order.order_type === 'buy' ? 'شراء' : 'بيع'}</td>
                    <td>${formatNumber(order.price)}</td>
                    <td>${formatNumber(order.original_amount)}</td>
                    <td>${formatNumber(order.filled_amount)}</td>
                    <td class="status ${order.status}">${order.status}</td>
                    <td>${formatDate(order.created_at)}</td>
                    <td><button class="btn ghost" data-cancel="${order.id}">إلغاء</button></td>
                </tr>
            `).join("");
        };

        const renderTrades = (trades) => {
            if (!trades || !trades.length) {
                tradesEl.innerHTML = '<tr><td colspan="4" class="muted" style="text-align:center; padding: 1.5rem;">لا توجد صفقات حديثة</td></tr>';
                return;
            }
            tradesEl.innerHTML = trades.map((trade) => `
                <tr>
                    <td>${formatNumber(trade.price)}</td>
                    <td>${formatNumber(trade.amount)}</td>
                    <td>${formatNumber(trade.total)}</td>
                    <td>${formatDate(trade.created_at)}</td>
                </tr>
            `).join("");
        };

        pairSelect.addEventListener('change', () => {
            const url = new URL(window.location.href);
            url.searchParams.set('pair', pairSelect.value);
            window.location.href = url.toString();
        });

        createOrderForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            createOrderMessage.textContent = '';
            const formData = new FormData(createOrderForm);
            const body = {};
            for (const [key, value] of formData.entries()) {
                body[key] = value;
            }
            try {
                const res = await fetch('api_trading.php?action=create_order', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(body)
                });
                const data = await res.json();
                if (!data.success) {
                    throw new Error(data.message);
                }
                createOrderMessage.textContent = data.message;
                createOrderMessage.className = 'message success';
                createOrderForm.reset();
                refreshOrderData();
            } catch (error) {
                createOrderMessage.textContent = error.message;
                createOrderMessage.className = 'message error';
            }
        });

        myOrdersEl.addEventListener('click', async (event) => {
            const button = event.target.closest('button[data-cancel]');
            if (!button) return;
            const orderId = button.dataset.cancel;
            button.disabled = true;
            try {
                const res = await fetch('api_trading.php?action=cancel_order', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({order_id: orderId})
                });
                const data = await res.json();
                if (!data.success) {
                    throw new Error(data.message);
                }
                refreshOrderData();
            } catch (error) {
                alert(error.message);
            } finally {
                button.disabled = false;
            }
        });

        const refreshOrderData = async () => {
            const url = new URL(window.location.href);
            const pair = url.searchParams.get('pair') ?? payload.pair;
            const [base, quote] = pair.split('/');
            try {
                const [orderbookRes, myOrdersRes, tradesRes] = await Promise.all([
                    fetch(`api_trading.php?action=orderbook&base=${base}&quote=${quote}`),
                    fetch(`api_trading.php?action=my_orders&base=${base}&quote=${quote}`),
                    fetch(`api_trading.php?action=trades&base=${base}&quote=${quote}&limit=25`)
                ]);
                const orderbookData = await orderbookRes.json();
                const myOrdersData = await myOrdersRes.json();
                const tradesData = await tradesRes.json();
                renderOrderRows(orderbookData.orderbook.bids ?? [], buyOrdersEl, 'buy');
                renderOrderRows(orderbookData.orderbook.asks ?? [], sellOrdersEl, 'sell');
                renderMyOrders(myOrdersData.orders ?? []);
                renderTrades(tradesData.trades ?? []);
            } catch (error) {
                console.error(error);
            }
        };

        logoutBtn.addEventListener('click', async (event) => {
            event.preventDefault();
            await fetch('auth.php?action=logout');
            window.location.href = 'login.php';
        });

        renderOrderRows(payload.orderbook?.bids ?? [], buyOrdersEl, 'buy');
        renderOrderRows(payload.orderbook?.asks ?? [], sellOrdersEl, 'sell');
        renderMyOrders(payload.userOrders ?? []);
        renderTrades(payload.recentTrades ?? []);
    </script>
</body>
</html>
