<?php
session_start();
require_once 'config.php';
require_once 'classes/OrderBook.php';
require_once 'classes/TradingEngine.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$action = $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'];
$orderBook = new OrderBook($pdo);
$engine = new TradingEngine($pdo);

$response = ['success' => false, 'message' => 'إجراء غير معروف'];

try {
    if ($action === 'create_order' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        $base_coin = $data['base_coin'] ?? '';
        $quote_coin = $data['quote_coin'] ?? '';
        $order_type = $data['type'] ?? '';
        $price = (float)($data['price'] ?? 0);
        $amount = (float)($data['amount'] ?? 0);
        
        if (!$base_coin || !$quote_coin || !$order_type || $price <= 0 || $amount <= 0) {
            $response = ['success' => false, 'message' => 'بيانات غير صحيحة'];
        } else {
            $result = $orderBook->createOrder($user_id, $order_type, $base_coin, $quote_coin, $price, $amount);
            $response = $result;
            
            if ($result['success']) {
                $engine->matchOrders($base_coin, $quote_coin);
            }
        }
    }
    
    elseif ($action === 'cancel_order' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $order_id = (int)($data['order_id'] ?? 0);
        
        if (!$order_id) {
            $response = ['success' => false, 'message' => 'معرف الطلب غير صحيح'];
        } else {
            $response = $orderBook->cancelOrder($order_id, $user_id);
        }
    }
    
    elseif ($action === 'orderbook') {
        $base_coin = $_GET['base'] ?? 'BTC';
        $quote_coin = $_GET['quote'] ?? 'USD';
        $depth = (int)($_GET['depth'] ?? 20);
        
        $orderbook = $orderBook->getOrderBook($base_coin, $quote_coin, $depth);
        $market_data = $orderBook->getMarketData($base_coin, $quote_coin);
        $stats = $orderBook->getOrderStats($base_coin, $quote_coin);
        
        $response = [
            'success' => true,
            'pair' => "$base_coin/$quote_coin",
            'orderbook' => $orderbook,
            'market_data' => $market_data,
            'stats' => $stats
        ];
    }
    
    elseif ($action === 'my_orders') {
        $status = $_GET['status'] ?? null;
        $base_coin = $_GET['base'] ?? null;
        $quote_coin = $_GET['quote'] ?? null;
        
        $orders = $orderBook->getUserOrders($user_id, $base_coin, $quote_coin, $status, 100);
        
        $response = [
            'success' => true,
            'orders' => $orders,
            'total' => count($orders)
        ];
    }
    
    elseif ($action === 'open_orders') {
        $orders = $orderBook->getOpenOrders($user_id);
        
        $response = [
            'success' => true,
            'orders' => $orders,
            'total' => count($orders)
        ];
    }
    
    elseif ($action === 'order_detail') {
        $order_id = (int)($_GET['id'] ?? 0);
        
        if (!$order_id) {
            $response = ['success' => false, 'message' => 'معرف الطلب غير صحيح'];
        } else {
            $order = $orderBook->getOrderDetail($order_id, $user_id);
            if ($order) {
                $response = ['success' => true, 'order' => $order];
            } else {
                $response = ['success' => false, 'message' => 'الطلب غير موجود'];
            }
        }
    }
    
    elseif ($action === 'trades') {
        $base_coin = $_GET['base'] ?? 'BTC';
        $quote_coin = $_GET['quote'] ?? 'USD';
        $limit = (int)($_GET['limit'] ?? 50);
        
        $trades = $engine->getTrades($base_coin, $quote_coin, $limit);
        
        $response = [
            'success' => true,
            'pair' => "$base_coin/$quote_coin",
            'trades' => $trades,
            'total' => count($trades)
        ];
    }
    
    elseif ($action === 'my_trades') {
        $limit = (int)($_GET['limit'] ?? 50);
        $trades = $engine->getUserTrades($user_id, $limit);
        
        $response = [
            'success' => true,
            'trades' => $trades,
            'total' => count($trades)
        ];
    }
    
    elseif ($action === 'trade_stats') {
        $base_coin = $_GET['base'] ?? 'BTC';
        $quote_coin = $_GET['quote'] ?? 'USD';
        $period = $_GET['period'] ?? '24h';
        
        $stats = $engine->getTradeStats($base_coin, $quote_coin, $period);
        
        $response = [
            'success' => true,
            'pair' => "$base_coin/$quote_coin",
            'period' => $period,
            'stats' => $stats
        ];
    }
    
    elseif ($action === 'trading_pairs') {
        $pairs = $orderBook->getTradingPairs();
        
        $response = [
            'success' => true,
            'pairs' => $pairs,
            'total' => count($pairs)
        ];
    }
    
    elseif ($action === 'market_data') {
        $base_coin = $_GET['base'] ?? 'BTC';
        $quote_coin = $_GET['quote'] ?? 'USD';
        
        $data = $orderBook->getMarketData($base_coin, $quote_coin);
        
        $response = [
            'success' => true,
            'market_data' => $data
        ];
    }
    
    elseif ($action === 'match_orders' && isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
        $base_coin = $_GET['base'] ?? 'BTC';
        $quote_coin = $_GET['quote'] ?? 'USD';
        
        $result = $engine->matchOrders($base_coin, $quote_coin);
        $response = $result;
    }

} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'خطأ: ' . $e->getMessage()];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
