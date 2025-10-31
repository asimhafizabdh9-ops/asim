<?php
session_start();
require_once 'config.php';
require_once 'security.php';
requireAuth();

require_once 'classes/OrderBook.php';
require_once 'classes/TradingEngine.php';

$orderBook = new OrderBook($pdo);
$engine = new TradingEngine($pdo);

$trading_pairs = $orderBook->getTradingPairs();
$selected_pair = $_GET['pair'] ?? 'BTC/USD';
if (strpos($selected_pair, '/') === false) {
    $selected_pair .= '/USD';
}
list($base_coin, $quote_coin) = explode('/', $selected_pair);

$orderbook_data = $orderBook->getOrderBook($base_coin, $quote_coin, 10);
$market_data = $orderBook->getMarketData($base_coin, $quote_coin);
$user_orders = $orderBook->getUserOrders($_SESSION['user_id'], $base_coin, $quote_coin, null, 10);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة التداول - <?php echo htmlspecialchars($selected_pair); ?></title>
    <style>
        :root {
            --accent: #3a86ff;
            --accent-soft: rgba(58, 134, 255, 0.12);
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
            max-width: 1600px;
            margin: 0 auto;
            padding: 1rem;
            display: grid;
            gap: 1.5rem;
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            background: rgba(30, 41, 59, 0.5);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        
        h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }
        
        .pair-selector {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .pair-btn {
            padding: 0.5rem 1rem;
            background: rgba(58, 134, 255, 0.1);
            border: 1px solid rgba(58, 134, 255, 0.3);
            border-radius: 8px;
            color: inherit;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .pair-btn:hover,
        .pair-btn.active {
            background: var(--accent);
            border-color: var(--accent);
            color: white;
        }
        
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1.5rem;
        }
        
        @media (max-width: 1200px) {
            .main-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .card {
            background: rgba(30, 41, 59, 0.5);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 0.75rem;
        }
        
        .orderbook-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            grid-column: 1 / 2;
        }
        
        .orderbook-side {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .orderbook-side.sell .orderbook-item {
            border-left-color: var(--danger);
        }
        
        .orderbook-side.buy .orderbook-item {
            border-left-color: var(--success);
        }
        
        .orderbook-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem;
            background: rgba(148, 163, 184, 0.08);
            border-radius: 6px;
            border-left: 3px solid transparent;
            font-size: 0.9rem;
        }
        
        .form-group {
            display: grid;
            gap: 0.35rem;
        }
        
        label {
            font-size: 0.9rem;
            color: var(--muted);
        }
        
        input, select {
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(15, 23, 42, 0.6);
            color: inherit;
            padding: 0.75rem;
            border-radius: 8px;
            font: inherit;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }
        
        button {
            padding: 0.85rem;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font: inherit;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(58, 134, 255, 0.3);
        }
        
        button.danger {
            background: var(--danger);
        }
        
        button.success {
            background: var(--success);
        }
        
        .market-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }
        
        .info-item {
            background: rgba(148, 163, 184, 0.08);
            padding: 0.75rem;
            border-radius: 8px;
        }
        
        .info-label {
            font-size: 0.85rem;
            color: var(--muted);
        }
        
        .info-value {
            font-size: 1.2rem;
            font-weight: 700;
            margin-top: 0.25rem;
        }
        
        .trades-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        
        .trades-table th {
            background: rgba(148, 163, 184, 0.08);
            padding: 0.75rem;
            text-align: right;
            font-weight: 600;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            color: var(--muted);
        }
        
        .trades-table td {
            padding: 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            text-align: right;
        }
        
        .trades-table tr:hover {
            background: rgba(148, 163, 184, 0.05);
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.75rem;
            background: rgba(58, 134, 255, 0.2);
            color: var(--accent);
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-badge.filled {
            background: rgba(74, 222, 128, 0.2);
            color: var(--success);
        }
        
        .status-badge.partial {
            background: rgba(250, 204, 21, 0.2);
            color: var(--warning);
        }
        
        .price-up {
            color: var(--success);
        }
        
        .price-down {
            color: var(--danger);
        }
        
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .message.success {
            background: rgba(74, 222, 128, 0.1);
            color: var(--success);
            border: 1px solid var(--success);
        }
        
        .message.error {
            background: rgba(248, 113, 113, 0.1);
            color: var(--danger);
            border: 1px solid var(--danger);
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📊 منصة التداول</h1>
            <div class="pair-selector">
                <?php foreach (array_slice($trading_pairs, 0, 8) as $pair): ?>
                    <a href="?pair=<?php echo urlencode($pair['base_coin'] . '/' . $pair['quote_coin']); ?>" 
                       class="pair-btn <?php echo ($pair['base_coin'] . '/' . $pair['quote_coin'] === $selected_pair) ? 'active' : ''; ?>">
                        <?php echo $pair['base_coin']; ?>/<?php echo $pair['quote_coin']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </header>
        
        <div class="main-grid">
            <div class="card">
                <div class="card-title">📈 بيانات السوق</div>
                <div class="market-info">
                    <div class="info-item">
                        <div class="info-label">السعر الحالي</div>
                        <div class="info-value"><?php echo number_format($market_data['last_price'] ?? 0, 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">أعلى 24س</div>
                        <div class="info-value"><?php echo number_format($market_data['highest_24h'] ?? 0, 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">أقل 24س</div>
                        <div class="info-value"><?php echo number_format($market_data['lowest_24h'] ?? 0, 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">الحجم 24س</div>
                        <div class="info-value"><?php echo number_format($market_data['volume_24h'] ?? 0, 0); ?></div>
                    </div>
                </div>
                
                <div class="card-title" style="margin-top: 1rem;">📋 دفتر الطلبات</div>
                <div class="orderbook-section">
                    <div class="orderbook-side sell">
                        <strong style="text-align: center; color: var(--danger);">طلبات البيع</strong>
                        <?php if (empty($orderbook_data['asks'])): ?>
                            <p style="text-align: center; color: var(--muted);">لا توجد طلبات بيع</p>
                        <?php else: ?>
                            <?php foreach ($orderbook_data['asks'] as $order): ?>
                                <div class="orderbook-item">
                                    <span><?php echo number_format($order['price'], 2); ?></span>
                                    <span><?php echo number_format($order['total_amount'], 4); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="orderbook-side buy">
                        <strong style="text-align: center; color: var(--success);">طلبات الشراء</strong>
                        <?php if (empty($orderbook_data['bids'])): ?>
                            <p style="text-align: center; color: var(--muted);">لا توجد طلبات شراء</p>
                        <?php else: ?>
                            <?php foreach ($orderbook_data['bids'] as $order): ?>
                                <div class="orderbook-item">
                                    <span><?php echo number_format($order['price'], 2); ?></span>
                                    <span><?php echo number_format($order['total_amount'], 4); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-title">➕ إنشاء طلب جديد</div>
                <form id="orderForm">
                    <div class="form-group">
                        <label>نوع الطلب</label>
                        <select name="type" id="orderType" required>
                            <option value="buy">🟢 شراء</option>
                            <option value="sell">🔴 بيع</option>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>السعر</label>
                            <input type="number" name="price" step="0.01" placeholder="0.00" required>
                        </div>
                        <div class="form-group">
                            <label>الكمية</label>
                            <input type="number" name="amount" step="0.00000001" placeholder="0.00000000" required>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">إجمالي التكلفة</div>
                        <div class="info-value" id="totalCost">0.00</div>
                    </div>
                    
                    <button type="submit">إرسال الطلب 🚀</button>
                </form>
                
                <div id="message"></div>
            </div>
            
            <div class="card">
                <div class="card-title">📋 طلباتي المفتوحة</div>
                <?php if (empty($user_orders)): ?>
                    <p style="text-align: center; color: var(--muted);">لا توجد طلبات مفتوحة</p>
                <?php else: ?>
                    <table class="trades-table">
                        <thead>
                            <tr>
                                <th>النوع</th>
                                <th>السعر</th>
                                <th>الكمية</th>
                                <th>الحالة</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($user_orders as $order): ?>
                                <tr>
                                    <td>
                                        <?php echo $order['order_type'] === 'buy' ? '🟢 شراء' : '🔴 بيع'; ?>
                                    </td>
                                    <td><?php echo number_format($order['price'], 2); ?></td>
                                    <td><?php echo number_format($order['remaining_amount'], 4); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $order['status']; ?>">
                                            <?php echo match($order['status']) {
                                                'pending' => 'قيد الانتظار',
                                                'partial' => 'جزئي',
                                                'filled' => 'مكتمل',
                                                'cancelled' => 'ملغى',
                                                default => $order['status']
                                            }; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (in_array($order['status'], ['pending', 'partial'])): ?>
                                            <button class="danger" onclick="cancelOrder(<?php echo $order['id']; ?>)">إلغاء</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        const base_coin = '<?php echo $base_coin; ?>';
        const quote_coin = '<?php echo $quote_coin; ?>';
        
        document.getElementById('orderForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = {
                type: document.querySelector('select[name="type"]').value,
                base_coin: base_coin,
                quote_coin: quote_coin,
                price: parseFloat(document.querySelector('input[name="price"]').value),
                amount: parseFloat(document.querySelector('input[name="amount"]').value)
            };
            
            try {
                const response = await fetch('api_trading.php?action=create_order', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(formData)
                });
                
                const result = await response.json();
                const messageDiv = document.getElementById('message');
                
                if (result.success) {
                    messageDiv.className = 'message success';
                    messageDiv.textContent = '✓ ' + result.message;
                    document.getElementById('orderForm').reset();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    messageDiv.className = 'message error';
                    messageDiv.textContent = '✗ ' + result.message;
                }
            } catch (error) {
                document.getElementById('message').className = 'message error';
                document.getElementById('message').textContent = '✗ حدث خطأ: ' + error.message;
            }
        });
        
        document.querySelectorAll('input[name="price"], input[name="amount"]').forEach(input => {
            input.addEventListener('input', () => {
                const price = parseFloat(document.querySelector('input[name="price"]').value) || 0;
                const amount = parseFloat(document.querySelector('input[name="amount"]').value) || 0;
                document.getElementById('totalCost').textContent = (price * amount).toFixed(2);
            });
        });
        
        async function cancelOrder(orderId) {
            if (!confirm('هل تأكد من إلغاء الطلب؟')) return;
            
            try {
                const response = await fetch('api_trading.php?action=cancel_order', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({order_id: orderId})
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('✓ تم إلغاء الطلب بنجاح');
                    location.reload();
                } else {
                    alert('✗ ' + result.message);
                }
            } catch (error) {
                alert('✗ حدث خطأ: ' + error.message);
            }
        }
    </script>
</body>
</html>
