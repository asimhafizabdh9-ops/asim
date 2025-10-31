<?php
require_once 'config.php';
require_once 'security.php';
require_once 'classes/Analytics.php';

requireAuth();

$analytics = new Analytics($pdo);
$user_id = $_SESSION['user_id'];

$trading_stats = $analytics->getUserTradingStats($user_id);
$profit_loss = $analytics->getUserProfitLoss($user_id);
$transaction_chart = $analytics->getUserTransactionChart($user_id, 30);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير والإحصائيات</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        }
        body {
            font-family: "Cairo", sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 2rem;
        }
        header {
            margin-bottom: 3rem;
        }
        header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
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
        .stat-card h3 {
            color: var(--muted);
            font-size: 0.9rem;
            margin-bottom: 1rem;
            text-transform: uppercase;
        }
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .stat-change {
            font-size: 0.85rem;
        }
        .stat-change.positive {
            color: var(--success);
        }
        .stat-change.negative {
            color: var(--danger);
        }
        .chart-container {
            position: relative;
            height: 400px;
            margin-bottom: 2rem;
        }
        .chart-card {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .chart-card h2 {
            margin-bottom: 1.5rem;
            font-size: 1.4rem;
        }
        .back-btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: var(--accent);
            color: white;
            border-radius: 12px;
            text-decoration: none;
            margin-bottom: 2rem;
            transition: all 0.2s;
        }
        .back-btn:hover {
            transform: translateY(-2px);
        }
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            header h1 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <a href="dashboard.php" class="back-btn">← العودة للوحة التحكم</a>

    <header>
        <h1>التقارير والإحصائيات 📊</h1>
        <p style="color: var(--muted);">تحليل شامل لنشاطك التجاري</p>
    </header>

    <div class="grid">
        <div class="card stat-card">
            <h3>إجمالي المعاملات</h3>
            <div class="stat-value"><?php echo $trading_stats['total_trades']; ?></div>
            <div class="stat-change">
                <?php echo $trading_stats['total_buys']; ?> شراء | <?php echo $trading_stats['total_sells']; ?> بيع
            </div>
        </div>

        <div class="card stat-card">
            <h3>الربح/الخسارة</h3>
            <div class="stat-value <?php echo $profit_loss['profit_loss'] >= 0 ? 'positive' : 'negative'; ?>" style="color: <?php echo $profit_loss['profit_loss'] >= 0 ? 'var(--success)' : 'var(--danger)'; ?>">
                $<?php echo number_format($profit_loss['profit_loss'], 2); ?>
            </div>
            <div class="stat-change">العائد: <?php echo $profit_loss['roi'] >= 0 ? '+' : ''; ?><?php echo number_format($profit_loss['roi'], 2); ?>%</div>
        </div>

        <div class="card stat-card">
            <h3>إجمالي العمولات</h3>
            <div class="stat-value">$<?php echo number_format($trading_stats['total_fees_paid'], 2); ?></div>
            <div class="stat-change">متوسط: $<?php echo number_format($trading_stats['avg_fee'], 4); ?></div>
        </div>

        <div class="card stat-card">
            <h3>أيام التداول</h3>
            <div class="stat-value"><?php echo $trading_stats['trading_days']; ?></div>
            <div class="stat-change">يوم</div>
        </div>

        <div class="card stat-card">
            <h3>إجمالي المشتريات</h3>
            <div class="stat-value">$<?php echo number_format($profit_loss['total_bought'], 2); ?></div>
            <div class="stat-change"><?php echo $trading_stats['total_buys']; ?> عملية</div>
        </div>

        <div class="card stat-card">
            <h3>إجمالي المبيعات</h3>
            <div class="stat-value">$<?php echo number_format($profit_loss['total_sold'], 2); ?></div>
            <div class="stat-change"><?php echo $trading_stats['total_sells']; ?> عملية</div>
        </div>
    </div>

    <div class="chart-card">
        <h2>نشاط التداول - آخر 30 يوم</h2>
        <div class="chart-container">
            <canvas id="transactionChart"></canvas>
        </div>
    </div>

    <div class="chart-card">
        <h2>توزيع المعاملات حسب النوع</h2>
        <div class="chart-container" style="height: 300px;">
            <canvas id="transactionTypeChart"></canvas>
        </div>
    </div>

    <script>
        const transactionData = <?php echo json_encode($transaction_chart, JSON_UNESCAPED_UNICODE); ?>;
        
        const dates = transactionData.map(d => d.date);
        const transactions = transactionData.map(d => d.transactions);
        const buyVolume = transactionData.map(d => parseFloat(d.buy_volume || 0));
        const sellVolume = transactionData.map(d => parseFloat(d.sell_volume || 0));

        const ctx = document.getElementById('transactionChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'حجم الشراء ($)',
                        data: buyVolume,
                        borderColor: '#3a86ff',
                        backgroundColor: 'rgba(58, 134, 255, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'حجم البيع ($)',
                        data: sellVolume,
                        borderColor: '#4ade80',
                        backgroundColor: 'rgba(74, 222, 128, 0.1)',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#f8fafc' }
                    }
                },
                scales: {
                    y: {
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(148, 163, 184, 0.1)' }
                    },
                    x: {
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(148, 163, 184, 0.1)' }
                    }
                }
            }
        });

        const ctx2 = document.getElementById('transactionTypeChart').getContext('2d');
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: ['شراء', 'بيع', 'تحويل'],
                datasets: [{
                    data: [
                        <?php echo $trading_stats['total_buys']; ?>,
                        <?php echo $trading_stats['total_sells']; ?>,
                        <?php echo $trading_stats['total_transfers']; ?>
                    ],
                    backgroundColor: [
                        '#3a86ff',
                        '#4ade80',
                        '#fbbf24'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#f8fafc' }
                    }
                }
            }
        });
    </script>
</body>
</html>
