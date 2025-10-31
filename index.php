<?php
mb_internal_encoding('UTF-8');
$apiUrl = 'https://api.coingecko.com/api/v3/coins/markets?vs_currency=usd&order=market_cap_desc&per_page=20&page=1&sparkline=false&price_change_percentage=24h';
$fallbackData = [
    [
        'id' => 'bitcoin',
        'symbol' => 'btc',
        'name' => 'Bitcoin',
        'image' => 'https://assets.coingecko.com/coins/images/1/thumb/bitcoin.png',
        'current_price' => 68000,
        'market_cap' => 1340000000000,
        'total_volume' => 26000000000,
        'price_change_percentage_24h' => 2.5,
        'last_updated' => gmdate('c')
    ],
    [
        'id' => 'ethereum',
        'symbol' => 'eth',
        'name' => 'Ethereum',
        'image' => 'https://assets.coingecko.com/coins/images/279/thumb/ethereum.png',
        'current_price' => 3500,
        'market_cap' => 420000000000,
        'total_volume' => 18000000000,
        'price_change_percentage_24h' => -1.2,
        'last_updated' => gmdate('c')
    ],
    [
        'id' => 'tether',
        'symbol' => 'usdt',
        'name' => 'Tether',
        'image' => 'https://assets.coingecko.com/coins/images/325/thumb/Tether-logo.png',
        'current_price' => 1,
        'market_cap' => 112000000000,
        'total_volume' => 48000000000,
        'price_change_percentage_24h' => 0.01,
        'last_updated' => gmdate('c')
    ]
];
function requestMarketData(string $url): array
{
    $handle = curl_init($url);
    if (!$handle) {
        return [];
    }
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_USERAGENT => 'SimpleCryptoPlatform/1.0',
    ]);
    $response = curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);
    if ($response === false || $status !== 200) {
        return [];
    }
    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : [];
}
function escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function formatCompact(float $value): string
{
    $suffixes = ['', 'K', 'M', 'B', 'T'];
    $index = 0;
    while ($value >= 1000 && $index < count($suffixes) - 1) {
        $value /= 1000;
        $index++;
    }
    $decimals = $value >= 100 ? 0 : 2;
    return number_format($value, $decimals, '.', ',') . $suffixes[$index];
}
function formatCurrency(float $value): string
{
    return '$' . number_format($value, 2, '.', ',');
}
function formatPercent(float $value): string
{
    return ($value >= 0 ? '+' : '') . number_format($value, 2, '.', ',') . '%';
}
function resolveUpdated(array $data): string
{
    $timestamps = [];
    foreach ($data as $item) {
        if (!empty($item['last_updated'])) {
            $timestamps[] = $item['last_updated'];
        }
    }
    if (!$timestamps) {
        return gmdate('c');
    }
    rsort($timestamps);
    return $timestamps[0];
}
$marketData = requestMarketData($apiUrl);
$source = 'live';
if (!$marketData) {
    $marketData = $fallbackData;
    $source = 'fallback';
}
$marketData = array_values(array_slice($marketData, 0, 20));
$totalMarketCap = 0.0;
$totalVolume = 0.0;
$totalChange = 0.0;
$topMover = null;
foreach ($marketData as $coin) {
    $cap = isset($coin['market_cap']) ? (float) $coin['market_cap'] : 0.0;
    $volume = isset($coin['total_volume']) ? (float) $coin['total_volume'] : 0.0;
    $change = isset($coin['price_change_percentage_24h']) ? (float) $coin['price_change_percentage_24h'] : 0.0;
    $totalMarketCap += $cap;
    $totalVolume += $volume;
    $totalChange += $change;
    if ($topMover === null || $change > (float) ($topMover['price_change_percentage_24h'] ?? 0)) {
        $topMover = $coin;
    }
}
$count = count($marketData) ?: 1;
$averageChange = $totalChange / $count;
$metrics = [
    [
        'label' => 'إجمالي القيمة السوقية',
        'value' => formatCompact($totalMarketCap) . '$'
    ],
    [
        'label' => 'حجم التداول اليومي',
        'value' => formatCompact($totalVolume) . '$'
    ],
    [
        'label' => 'متوسط التغير 24س',
        'value' => formatPercent($averageChange)
    ],
    [
        'label' => 'أقوى عملة صاعدة',
        'value' => $topMover ? ($topMover['name'] ?? '--') : '--'
    ]
];
$updatedIso = resolveUpdated($marketData);
try {
    $updatedTime = new DateTime($updatedIso);
} catch (Exception $exception) {
    $updatedTime = new DateTime('now', new DateTimeZone('UTC'));
}
$updatedTime->setTimezone(new DateTimeZone('Asia/Riyadh'));
$updatedDisplay = $updatedTime->format('Y-m-d H:i');
$gainers = $marketData;
usort($gainers, function (array $a, array $b): int {
    $changeA = isset($a['price_change_percentage_24h']) ? (float) $a['price_change_percentage_24h'] : 0.0;
    $changeB = isset($b['price_change_percentage_24h']) ? (float) $b['price_change_percentage_24h'] : 0.0;
    return $changeB <=> $changeA;
});
$topGainers = array_values(array_slice($gainers, 0, min(4, count($gainers))));
$losersOrdered = array_values(array_reverse($gainers));
$topLosers = array_values(array_slice($losersOrdered, 0, min(4, count($losersOrdered))));
$volumes = $marketData;
usort($volumes, function (array $a, array $b): int {
    $volumeA = isset($a['total_volume']) ? (float) $a['total_volume'] : 0.0;
    $volumeB = isset($b['total_volume']) ? (float) $b['total_volume'] : 0.0;
    return $volumeB <=> $volumeA;
});
$topVolumes = array_values(array_slice($volumes, 0, min(4, count($volumes))));
$ticker = array_values(array_slice($gainers, 0, min(8, count($gainers))));
$statusMessage = $source === 'live' ? 'تم التحديث من CoinGecko' : 'تعذر الاتصال وتم عرض بيانات افتراضية';
$statusSuccess = $source === 'live';
$payload = [
    'data' => $marketData,
    'metrics' => $metrics,
    'updated' => $updatedIso,
    'status' => [
        'message' => $statusMessage,
        'success' => $statusSuccess
    ],
    'spotlight' => $topMover,
    'lists' => [
        'gainers' => $topGainers,
        'losers' => $topLosers,
        'volumes' => $topVolumes,
        'ticker' => $ticker
    ]
];
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة تداول العملات الرقمية</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: dark;
            font-family: "Cairo", system-ui, sans-serif;
            --bg: #0b0e11;
            --bg-soft: #13161c;
            --card: #181a1f;
            --card-soft: rgba(255, 255, 255, 0.04);
            --text: #f1f4f8;
            --muted: #9da6b8;
            --accent: #f0b90b;
            --accent-strong: #f8d12f;
            --accent-soft: rgba(240, 185, 11, 0.12);
            --danger: #f6465d;
            --success: #0ecb81;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            min-height: 100vh;
            background: linear-gradient(160deg, rgba(240, 185, 11, 0.05) 0%, rgba(19, 22, 28, 0.9) 55%, #090c10 100%);
            color: var(--text);
            padding: clamp(1.5rem, 3vw, 2.5rem);
            display: grid;
            gap: clamp(2rem, 4vw, 3rem);
        }
        a {
            color: inherit;
            text-decoration: none;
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
            letter-spacing: 0.3px;
        }
        .logo span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--accent), var(--accent-strong));
            color: #050505;
            font-weight: 700;
        }
        nav {
            display: flex;
            align-items: center;
            gap: clamp(1rem, 3vw, 2rem);
            flex-wrap: wrap;
            font-size: 0.95rem;
            color: var(--muted);
        }
        nav a {
            position: relative;
            padding: 0.35rem 0;
        }
        nav a::after {
            content: "";
            position: absolute;
            inset-inline-start: 0;
            inset-inline-end: 0;
            bottom: -0.4rem;
            height: 3px;
            border-radius: 999px;
            background: transparent;
            transition: background 0.3s ease;
        }
        nav a:hover::after {
            background: var(--accent);
        }
        .header-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 0.6rem 1.4rem;
            font-weight: 600;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
            border: 1px solid transparent;
        }
        .btn.solid {
            background: var(--accent);
            color: #050505;
        }
        .btn.solid:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 26px rgba(240, 185, 11, 0.25);
        }
        .btn.ghost {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text);
            border-color: rgba(255, 255, 255, 0.08);
        }
        .btn.ghost:hover {
            background: rgba(240, 185, 11, 0.18);
            border-color: var(--accent);
        }
        main {
            display: grid;
            gap: clamp(2rem, 4vw, 3.5rem);
        }
        .hero {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: clamp(1.5rem, 3vw, 2.5rem);
            background: linear-gradient(140deg, rgba(240, 185, 11, 0.16), rgba(24, 26, 31, 0.9));
            border-radius: 32px;
            padding: clamp(1.75rem, 3vw, 3rem);
            border: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            overflow: hidden;
        }
        .hero::after {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 80% 20%, rgba(240, 185, 11, 0.25), transparent 48%);
            pointer-events: none;
        }
        .hero-copy {
            display: grid;
            gap: 1.25rem;
            position: relative;
            z-index: 1;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            background: rgba(240, 185, 11, 0.16);
            color: var(--accent-strong);
            font-size: 0.85rem;
            font-weight: 600;
            width: fit-content;
        }
        .hero-copy h1 {
            font-size: clamp(2rem, 4vw, 3rem);
            line-height: 1.2;
        }
        .hero-copy p {
            color: var(--muted);
            line-height: 1.7;
            max-width: 50ch;
        }
        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .spotlight-meta {
            display: grid;
            gap: 1.25rem;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        }
        .spotlight-meta div {
            display: grid;
            gap: 0.35rem;
        }
        .spotlight-meta dt {
            font-size: 0.85rem;
            color: var(--muted);
        }
        .spotlight-meta dd {
            font-size: 1.35rem;
            font-weight: 600;
        }
        .hero-panel {
            position: relative;
            z-index: 1;
            background: rgba(12, 16, 21, 0.85);
            border-radius: 24px;
            padding: clamp(1.5rem, 3vw, 2.5rem);
            border: 1px solid rgba(255, 255, 255, 0.08);
            display: grid;
            gap: 1.25rem;
        }
        .hero-panel h2 {
            font-size: 1.4rem;
            font-weight: 700;
        }
        .hero-panel p {
            color: var(--muted);
            font-size: 0.95rem;
        }
        form {
            display: grid;
            gap: 1rem;
        }
        label {
            font-size: 0.85rem;
            color: var(--muted);
        }
        input,
        select {
            width: 100%;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(11, 14, 17, 0.9);
            color: var(--text);
            padding: 0.85rem 1rem;
            font: inherit;
        }
        input:focus,
        select:focus {
            outline: 2px solid var(--accent);
            outline-offset: 1px;
        }
        button {
            border: none;
            border-radius: 16px;
            background: var(--accent);
            color: #050505;
            font-weight: 700;
            padding: 0.85rem 1.75rem;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        button:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 26px rgba(240, 185, 11, 0.25);
        }
        .hero-result {
            font-size: 1.1rem;
            font-weight: 600;
            min-height: 1.5rem;
        }
        .metrics-section {
            display: grid;
        }
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
        }
        .metric-card {
            background: var(--card);
            border-radius: 20px;
            padding: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            display: grid;
            gap: 0.5rem;
        }
        .metric-card span {
            color: var(--muted);
            font-size: 0.85rem;
        }
        .metric-card strong {
            font-size: 1.4rem;
        }
        .market-section {
            display: grid;
            gap: 1.5rem;
            background: rgba(12, 16, 21, 0.85);
            border-radius: 28px;
            padding: clamp(1.5rem, 3vw, 2.5rem);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .market-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .market-top p {
            color: var(--muted);
            margin-top: 0.35rem;
        }
        .market-controls {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .search-control {
            position: relative;
        }
        .search-control input {
            padding-inline-start: 2.5rem;
            border-radius: 999px;
            background: rgba(24, 26, 31, 0.85);
        }
        .search-control svg {
            position: absolute;
            inset-inline-start: 1rem;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: var(--muted);
        }
        .status-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: center;
            font-size: 0.9rem;
            color: var(--muted);
        }
        .status-bar[data-success="0"] {
            color: var(--danger);
        }
        .ticker-strip {
            display: flex;
            gap: 1rem;
            overflow-x: auto;
            scrollbar-width: thin;
            padding: 0.75rem 0;
        }
        .ticker-strip::-webkit-scrollbar {
            height: 6px;
        }
        .ticker-strip::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 999px;
        }
        .ticker-item {
            min-width: 160px;
            background: rgba(24, 26, 31, 0.8);
            border-radius: 16px;
            padding: 0.75rem 1rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            display: grid;
            gap: 0.35rem;
        }
        .ticker-item span {
            font-size: 0.85rem;
            color: var(--muted);
        }
        .ticker-item strong {
            font-size: 1.05rem;
        }
        .market-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(250px, 320px);
            gap: 1.5rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 22px;
            overflow: hidden;
        }
        thead {
            background: rgba(255, 255, 255, 0.04);
        }
        th,
        td {
            padding: 1rem;
            text-align: right;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        }
        th {
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            color: var(--muted);
        }
        tbody tr {
            transition: background 0.2s ease;
        }
        tbody tr:hover {
            background: rgba(255, 255, 255, 0.04);
        }
        .coin {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .coin img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
        }
        .coin span {
            display: block;
            font-size: 0.85rem;
            color: var(--muted);
        }
        .change {
            font-weight: 600;
        }
        .change.up {
            color: var(--success);
        }
        .change.down {
            color: var(--danger);
        }
        .market-sidebar {
            display: grid;
            gap: 1rem;
        }
        .side-card {
            background: rgba(24, 26, 31, 0.85);
            border-radius: 20px;
            padding: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: grid;
            gap: 0.85rem;
        }
        .side-card h3 {
            font-size: 1.05rem;
            font-weight: 700;
        }
        .side-card ul {
            list-style: none;
            display: grid;
            gap: 0.75rem;
        }
        .side-card li {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            font-size: 0.9rem;
        }
        .side-card li .symbol {
            font-weight: 700;
        }
        .side-card li .name {
            color: var(--muted);
            font-size: 0.8rem;
        }
        .side-card li .value {
            font-weight: 600;
        }
        .side-card li .value.up {
            color: var(--success);
        }
        .side-card li .value.down {
            color: var(--danger);
        }
        .side-card li.empty {
            color: var(--muted);
            justify-content: center;
        }
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
        }
        .feature-card {
            background: rgba(12, 16, 21, 0.85);
            border-radius: 24px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: grid;
            gap: 0.75rem;
        }
        .feature-card strong {
            font-size: 1.1rem;
        }
        .feature-card p {
            color: var(--muted);
            font-size: 0.9rem;
            line-height: 1.6;
        }
        .feature-card a {
            color: var(--accent-strong);
            font-weight: 600;
            font-size: 0.9rem;
        }
        .competitive-section {
            background: rgba(12, 16, 21, 0.85);
            border-radius: 28px;
            padding: clamp(1.75rem, 3vw, 2.75rem);
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: grid;
            gap: 1.5rem;
        }
        .competitive-section h2 {
            font-size: 1.6rem;
        }
        .competitive-list {
            list-style: none;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1rem;
        }
        .competitive-item {
            background: rgba(9, 12, 16, 0.9);
            border-radius: 24px;
            padding: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }
        .competitive-index {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 14px;
            background: rgba(240, 185, 11, 0.2);
            color: var(--accent-strong);
            font-weight: 700;
            font-size: 1rem;
        }
        .competitive-item strong {
            font-size: 1.05rem;
        }
        .competitive-item p {
            color: var(--muted);
            font-size: 0.9rem;
            margin-top: 0.35rem;
        }
        .cta-banner {
            background: linear-gradient(125deg, rgba(240, 185, 11, 0.2), rgba(14, 203, 129, 0.1));
            border-radius: 28px;
            padding: clamp(1.75rem, 3vw, 2.5rem);
            border: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
        }
        .cta-banner h2 {
            font-size: 1.6rem;
        }
        .cta-banner p {
            color: var(--muted);
            max-width: 46ch;
        }
        footer {
            text-align: center;
            color: var(--muted);
            font-size: 0.85rem;
        }
        @media (max-width: 1080px) {
            .market-layout {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            header {
                justify-content: center;
            }
            .header-actions {
                width: 100%;
                justify-content: center;
            }
            .hero {
                padding: 1.5rem;
            }
            .spotlight-meta {
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            }
            .market-section {
                padding: 1.5rem;
            }
            th,
            td {
                padding: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <span>◇</span>
            <div>منصة التبادل</div>
        </div>
        <nav>
            <a href="trading.php">التداول الفوري</a>
            <a href="wallets.php">المحفظة والإيداع/السحب</a>
            <a href="p2p.php">التداول P2P</a>
            <a href="services.php">المدفوعات والخدمات</a>
        </nav>
        <div class="header-actions">
            <a class="btn ghost" href="login.php">تسجيل الدخول</a>
            <a class="btn solid" href="trading.php">ابدأ التداول</a>
        </div>
    </header>
    <main>
        <section class="hero">
            <div class="hero-copy">
                <div class="badge">منصة متكاملة على غرار Binance</div>
                <h1>تداول العملات الرقمية بثقة على منصتنا الاحترافية</h1>
                <p>تابع الأسعار الحية، نفذ أوامر التداول الفوري وP2P، أدر محافظك الرقمية، واستفد من أفضل رسوم السوق في منصة واحدة متكاملة بواجهة عربية بالكامل.</p>
                <div class="hero-actions">
                    <a class="btn solid" href="trading.php">ابدأ التداول الآن</a>
                    <a class="btn ghost" href="wallets.php">إدارة المحافظ</a>
                </div>
                <dl class="spotlight-meta">
                    <div>
                        <dt>العملة الأبرز</dt>
                        <dd id="spotlight-symbol">--</dd>
                    </div>
                    <div>
                        <dt>السعر اللحظي</dt>
                        <dd id="spotlight-price">--</dd>
                    </div>
                    <div>
                        <dt>التغير 24س</dt>
                        <dd id="spotlight-change">--</dd>
                    </div>
                </dl>
            </div>
            <div class="hero-panel">
                <h2>التحويل الفوري</h2>
                <p>حوّل عملاتك الرقمية إلى الدولار خلال ثوانٍ مع عرض حي للأسعار.</p>
                <form id="quick-trade-form">
                    <div>
                        <label for="quick-amount">المبلغ</label>
                        <input type="number" id="quick-amount" name="amount" placeholder="مثال: 2" min="0" step="any" required>
                    </div>
                    <div>
                        <label for="quick-coin">العملة الرقمية</label>
                        <select id="quick-coin" name="coin" required></select>
                    </div>
                    <button type="submit">تنفيذ التحويل</button>
                </form>
                <div class="hero-result" id="quick-result"></div>
            </div>
        </section>
        <section class="metrics-section">
            <div class="metrics-grid" id="metrics"></div>
        </section>
        <section class="market-section" id="markets">
            <div class="market-top">
                <div>
                    <h2>الأسواق المباشرة</h2>
                    <p>راقب الأداء اللحظي لأفضل الأزواج المتاحة للتداول على منصتك.</p>
                </div>
                <div class="market-controls">
                    <div class="search-control">
                        <input type="search" id="search" placeholder="ابحث عن عملة أو رمز" aria-label="بحث عن العملات">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <line x1="20" y1="20" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                    <button type="button" id="refresh">تحديث البيانات</button>
                </div>
            </div>
            <div class="status-bar" id="status-bar" data-success="<?php echo $statusSuccess ? '1' : '0'; ?>">
                <span id="status-message"><?php echo escape($statusMessage); ?></span>
                <span id="status-updated">آخر تحديث: <?php echo escape($updatedDisplay); ?></span>
            </div>
            <div class="ticker-strip" id="ticker-strip"></div>
            <div class="market-layout">
                <div class="market-table">
                    <table>
                        <thead>
                            <tr>
                                <th>الأصل</th>
                                <th>السعر</th>
                                <th>التغير 24س</th>
                                <th>الحجم 24س</th>
                                <th>القيمة السوقية</th>
                            </tr>
                        </thead>
                        <tbody id="market-table-body"></tbody>
                    </table>
                </div>
                <aside class="market-sidebar">
                    <div class="side-card">
                        <h3>الأكثر صعوداً</h3>
                        <ul id="top-gainers"></ul>
                    </div>
                    <div class="side-card">
                        <h3>الأكثر هبوطاً</h3>
                        <ul id="top-losers"></ul>
                    </div>
                    <div class="side-card">
                        <h3>أعلى حجم تداول</h3>
                        <ul id="top-volume"></ul>
                    </div>
                </aside>
            </div>
        </section>
        <section class="feature-grid">
            <article class="feature-card">
                <strong>التداول الفوري</strong>
                <p>نفّذ أوامر الشراء والبيع بالأولوية السعرية والزمنية مع واجهة احترافية تتيح تتبع عمق السوق في الوقت الفعلي.</p>
                <a href="trading.php">ابدأ الآن</a>
            </article>
            <article class="feature-card">
                <strong>تداول P2P</strong>
                <p>تواصل مباشرة مع المتداولين، حدّد مرونتك في طرق الدفع، واستفد من نظام الضمان الذكي لضمان صفقات آمنة.</p>
                <a href="p2p.php">تصفح العروض</a>
            </article>
            <article class="feature-card">
                <strong>محافظ متعددة</strong>
                <p>أنشئ محافظ فرعية للأصول المختلفة، حدد حدود السحب، وتابع الرصيد الإجمالي وحركة الأموال في لوحة واحدة.</p>
                <a href="wallets.php">إدارة المحافظ</a>
            </article>
            <article class="feature-card">
                <strong>الخدمات المالية</strong>
                <p>استفد من خطط الادخار المرن، عمليات الإقراض المضمونة، وبرامج المكافآت ذات المستويات المتعددة للمستخدمين النشطين.</p>
                <a href="services.php">اكتشف المزيد</a>
            </article>
        </section>
        <section class="competitive-section">
            <h2>ملخص المميزات التنافسية</h2>
            <ol class="competitive-list">
                <li class="competitive-item">
                    <span class="competitive-index">1</span>
                    <div>
                        <strong>⚡ أداء أسرع</strong>
                        <p>أداء بنية تحتية قادرة على معالجة أكثر من 10 ملايين طلب في الثانية</p>
                    </div>
                </li>
                <li class="competitive-item">
                    <span class="competitive-index">2</span>
                    <div>
                        <strong>🔒 أمان أقوى</strong>
                        <p>تأمين كامل مدعوم بصندوق حماية للأصول الرقمية</p>
                    </div>
                </li>
                <li class="competitive-item">
                    <span class="competitive-index">3</span>
                    <div>
                        <strong>🌍 محلية أفضل</strong>
                        <p>تركيز عربي حقيقي يلائم احتياجات المتداولين في المنطقة</p>
                    </div>
                </li>
                <li class="competitive-item">
                    <span class="competitive-index">4</span>
                    <div>
                        <strong>💸 رسوم أقل</strong>
                        <p>0.05% فقط عمولة تداول شفافة على كل الصفقات</p>
                    </div>
                </li>
                <li class="competitive-item">
                    <span class="competitive-index">5</span>
                    <div>
                        <strong>🤖 ذكاء أكثر</strong>
                        <p>مساعد ذكاء اصطناعي يتابع السوق ويقترح فرصاً مدروسة</p>
                    </div>
                </li>
                <li class="competitive-item">
                    <span class="competitive-index">6</span>
                    <div>
                        <strong>🎯 بساطة أفضل</strong>
                        <p>واجهة عربية بديهية وسريعة الاستجابة لكل الأجهزة</p>
                    </div>
                </li>
                <li class="competitive-item">
                    <span class="competitive-index">7</span>
                    <div>
                        <strong>🛡 حماية أكمل</strong>
                        <p>تقارير ضريبية وتغطية تأمينية تعزز موثوقية المنصة</p>
                    </div>
                </li>
                <li class="competitive-item">
                    <span class="competitive-index">8</span>
                    <div>
                        <strong>📱 تكامل أشمل</strong>
                        <p>تكامل كامل لكل خدمات التداول، المحافظ، والمدفوعات في مكان واحد</p>
                    </div>
                </li>
            </ol>
        </section>
        <section class="cta-banner">
            <div>
                <h2>جاهز للانتقال إلى مستوى تداول احترافي؟</h2>
                <p>قم بتفعيل حسابك، تحقق من الهوية، وابدأ التداول الفوري أو P2P مع تحديثات لحظية، رسوم شفافة، وأنظمة أمان متقدمة.</p>
            </div>
            <a class="btn solid" href="register.php">فتح حساب تداول</a>
        </section>
    </main>
    <footer>
        بيانات السوق مقدمة من واجهة CoinGecko. تحقق من الهوية مطلوب للالتزام بمعايير الامتثال المحلية.
    </footer>
    <script id="initial-market-data" type="application/json"><?php echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
    <script>
        const payload = JSON.parse(document.getElementById("initial-market-data").textContent);
        let marketData = payload.data;
        const metricsEl = document.getElementById("metrics");
        const tableBody = document.getElementById("market-table-body");
        const tickerStrip = document.getElementById("ticker-strip");
        const gainersEl = document.getElementById("top-gainers");
        const losersEl = document.getElementById("top-losers");
        const volumeEl = document.getElementById("top-volume");
        const statusBar = document.getElementById("status-bar");
        const statusMessageEl = document.getElementById("status-message");
        const statusUpdatedEl = document.getElementById("status-updated");
        const searchEl = document.getElementById("search");
        const refreshBtn = document.getElementById("refresh");
        const quickForm = document.getElementById("quick-trade-form");
        const quickSelect = document.getElementById("quick-coin");
        const quickAmount = document.getElementById("quick-amount");
        const quickResult = document.getElementById("quick-result");
        const spotlightSymbol = document.getElementById("spotlight-symbol");
        const spotlightPrice = document.getElementById("spotlight-price");
        const spotlightChange = document.getElementById("spotlight-change");
        const asNumber = (value) => Number(value ?? 0);
        const formatCurrency = (value) => new Intl.NumberFormat("ar-SA", { style: "currency", currency: "USD", maximumFractionDigits: 2 }).format(asNumber(value));
        const formatCompact = (value) => new Intl.NumberFormat("ar-SA", { notation: "compact", maximumFractionDigits: 2 }).format(Math.max(asNumber(value), 0));
        const formatPercent = (value) => {
            const numeric = asNumber(value);
            const sign = numeric >= 0 ? "+" : "";
            return `${sign}${numeric.toFixed(2)}%`;
        };
        const renderMetrics = (metrics) => {
            metricsEl.innerHTML = metrics.map((metric) => `
                <article class="metric-card">
                    <span>${metric.label}</span>
                    <strong>${metric.value}</strong>
                </article>
            `).join("");
        };
        const renderMarketRows = (data) => {
            if (!Array.isArray(data) || !data.length) {
                tableBody.innerHTML = `<tr><td colspan="5" style="text-align:center; padding: 2rem; color: var(--muted);">لا توجد بيانات متاحة</td></tr>`;
                return;
            }
            tableBody.innerHTML = data.map((coin) => {
                const price = formatCurrency(coin.current_price);
                const changeValue = asNumber(coin.price_change_percentage_24h);
                const changeClass = changeValue >= 0 ? "up" : "down";
                const volume = `${formatCompact(coin.total_volume)}$`;
                const marketCap = `${formatCompact(coin.market_cap)}$`;
                return `
                    <tr>
                        <td>
                            <div class="coin">
                                <img src="${coin.image}" alt="${coin.name}">
                                <div>
                                    <strong>${coin.name}</strong>
                                    <span>${(coin.symbol ?? "").toUpperCase()}</span>
                                </div>
                            </div>
                        </td>
                        <td>${price}</td>
                        <td class="change ${changeClass}">${formatPercent(changeValue)}</td>
                        <td>${volume}</td>
                        <td>${marketCap}</td>
                    </tr>
                `;
            }).join("");
        };
        const renderList = (element, items, formatter) => {
            if (!items || !items.length) {
                element.innerHTML = '<li class="empty">لا توجد بيانات</li>';
                return;
            }
            element.innerHTML = items.map(formatter).join("");
        };
        const listItemPercent = (item) => {
            const changeValue = asNumber(item.price_change_percentage_24h);
            const changeClass = changeValue >= 0 ? "up" : "down";
            return `
                <li>
                    <div>
                        <span class="symbol">${(item.symbol ?? "").toUpperCase()}</span>
                        <span class="name">${item.name}</span>
                    </div>
                    <span class="value ${changeClass}">${formatPercent(changeValue)}</span>
                </li>
            `;
        };
        const listItemVolume = (item) => {
            return `
                <li>
                    <div>
                        <span class="symbol">${(item.symbol ?? "").toUpperCase()}</span>
                        <span class="name">${item.name}</span>
                    </div>
                    <span class="value">${formatCompact(item.total_volume)}$</span>
                </li>
            `;
        };
        const renderTicker = (items) => {
            if (!items || !items.length) {
                tickerStrip.innerHTML = '';
                return;
            }
            tickerStrip.innerHTML = items.map((item) => {
                const changeValue = asNumber(item.price_change_percentage_24h);
                const changeClass = changeValue >= 0 ? "up" : "down";
                return `
                    <div class="ticker-item">
                        <span>${item.name} (${(item.symbol ?? "").toUpperCase()})</span>
                        <strong>${formatCurrency(item.current_price)}</strong>
                        <span class="change ${changeClass}">${formatPercent(changeValue)}</span>
                    </div>
                `;
            }).join("");
        };
        const updateConverterOptions = (data) => {
            if (!Array.isArray(data)) {
                quickSelect.innerHTML = '';
                return;
            }
            quickSelect.innerHTML = data.map((coin) => `
                <option value="${coin.current_price}" data-symbol="${(coin.symbol ?? "").toUpperCase()}">
                    ${coin.name} (${(coin.symbol ?? "").toUpperCase()})
                </option>
            `).join("");
        };
        const renderSpotlight = (spotlight) => {
            if (!spotlight) {
                spotlightSymbol.textContent = '--';
                spotlightPrice.textContent = '--';
                spotlightChange.textContent = '--';
                spotlightChange.classList.remove('up', 'down');
                return;
            }
            const symbol = (spotlight.symbol ?? '').toUpperCase();
            spotlightSymbol.textContent = spotlight.name ? `${spotlight.name} (${symbol})` : symbol;
            spotlightPrice.textContent = formatCurrency(spotlight.current_price);
            const changeValue = asNumber(spotlight.price_change_percentage_24h);
            spotlightChange.textContent = formatPercent(changeValue);
            spotlightChange.classList.remove('up', 'down');
            spotlightChange.classList.add(changeValue >= 0 ? 'up' : 'down');
        };
        const updateStatus = (message, updated, success) => {
            statusMessageEl.textContent = message;
            statusBar.dataset.success = success ? '1' : '0';
            const formatted = updated ? new Intl.DateTimeFormat('ar-SA', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(updated)) : new Intl.DateTimeFormat('ar-SA', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date());
            statusUpdatedEl.textContent = `آخر تحديث: ${formatted}`;
        };
        const applyPayload = (dataPayload) => {
            marketData = dataPayload.data;
            renderMetrics(dataPayload.metrics);
            renderMarketRows(marketData);
            updateConverterOptions(marketData);
            renderTicker(dataPayload.lists?.ticker ?? []);
            renderList(gainersEl, dataPayload.lists?.gainers ?? [], listItemPercent);
            renderList(losersEl, dataPayload.lists?.losers ?? [], listItemPercent);
            renderList(volumeEl, dataPayload.lists?.volumes ?? [], listItemVolume);
            renderSpotlight(dataPayload.spotlight);
            updateStatus(dataPayload.status.message, dataPayload.updated, dataPayload.status.success);
        };
        const filterCoins = (query) => {
            const normalized = query.trim().toLowerCase();
            if (!normalized) {
                renderMarketRows(marketData);
                return;
            }
            const filtered = marketData.filter((coin) => {
                const name = (coin.name ?? '').toLowerCase();
                const symbol = (coin.symbol ?? '').toLowerCase();
                return name.includes(normalized) || symbol.includes(normalized);
            });
            renderMarketRows(filtered);
        };
        refreshBtn.addEventListener('click', async () => {
            try {
                const response = await fetch(`?format=json&_=${Date.now()}`, { cache: 'no-store' });
                if (!response.ok) {
                    throw new Error('request_failed');
                }
                const dataPayload = await response.json();
                applyPayload(dataPayload);
            } catch (error) {
                updateStatus('تعذر التحديث، تم الاحتفاظ بالبيانات الحالية', payload.updated, false);
            }
        });
        searchEl.addEventListener('input', (event) => {
            filterCoins(event.target.value);
        });
        quickForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const amount = asNumber(new FormData(quickForm).get('amount'));
            const selected = quickSelect.selectedOptions[0];
            const price = asNumber(selected?.value ?? 0);
            const symbol = selected?.dataset.symbol ?? '';
            if (!Number.isFinite(amount) || amount <= 0 || !Number.isFinite(price) || price <= 0) {
                quickResult.textContent = 'يرجى إدخال قيمة صحيحة';
                return;
            }
            const usdValue = amount * price;
            quickResult.textContent = `${amount} ${symbol} = ${formatCurrency(usdValue)}`;
        });
        document.addEventListener('DOMContentLoaded', () => {
            applyPayload(payload);
        });
    </script>
</body>
</html>
