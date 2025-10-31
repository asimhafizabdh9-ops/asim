<?php
require_once 'config.php';
require_once 'classes/OrderBook.php';
require_once 'classes/TradingEngine.php';

$orderBook = new OrderBook($pdo);
$engine = new TradingEngine($pdo);

error_log('[' . date('Y-m-d H:i:s') . '] بدء تشغيل مطابقة الطلبات التلقائية');

try {
    $pairs = $orderBook->getTradingPairs();
    
    $total_trades = 0;
    
    foreach ($pairs as $pair) {
        $result = $engine->matchOrders($pair['base_coin'], $pair['quote_coin']);
        
        if ($result['success']) {
            $total_trades += $result['trades_executed'];
            error_log("[{$pair['base_coin']}/{$pair['quote_coin']}] {$result['message']}");
        } else {
            error_log("[{$pair['base_coin']}/{$pair['quote_coin']}] خطأ: {$result['message']}");
        }
    }
    
    error_log("[✓] تم تنفيذ $total_trades صفقة بنجاح");
    
} catch (Exception $e) {
    error_log('[✗] خطأ: ' . $e->getMessage());
}

error_log('[' . date('Y-m-d H:i:s') . '] انتهى تشغيل مطابقة الطلبات');
?>
