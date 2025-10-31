<?php
require_once 'config.php';
require_once 'classes/OrderBook.php';

$orderBook = new OrderBook($pdo);

$trading_pairs = [
    ['BTC', 'USD'],
    ['ETH', 'USD'],
    ['USDT', 'USD'],
    ['BNB', 'USD'],
    ['XRP', 'USD'],
    ['ADA', 'USD'],
    ['SOL', 'USD'],
    ['DOGE', 'USD'],
];

echo "🚀 جاري إضافة أزواج التداول...\n\n";

foreach ($trading_pairs as [$base, $quote]) {
    $result = $orderBook->addTradingPair($base, $quote, 0.00000001, 1000000);
    
    if ($result['success']) {
        echo "✓ تم إضافة $base/$quote\n";
    } else {
        echo "✗ فشل إضافة $base/$quote: " . $result['message'] . "\n";
    }
}

echo "\n✓ انتهى إعداد نظام التداول!\n";
echo "\nأزواج التداول المتاحة:\n";

$pairs = $orderBook->getTradingPairs();
foreach ($pairs as $pair) {
    echo "- {$pair['base_coin']}/{$pair['quote_coin']}\n";
}

echo "\nيمكنك الآن الوصول إلى:\n";
echo "- لوحة التداول: http://yoursite/trading.php\n";
echo "- API: http://yoursite/api_trading.php?action=trading_pairs\n";
?>
