<?php
require_once 'config.php';
require_once 'classes/Transaction.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$action = $_GET['action'] ?? '';
$transaction = new Transaction($pdo);
$user_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => 'إجراء غير معروف'];

if ($action === 'buy' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $transaction->buy(
        $user_id,
        $data['coin_symbol'] ?? '',
        $data['amount_usd'] ?? 0,
        $data['current_price'] ?? 0
    );
}
elseif ($action === 'sell' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $transaction->sell(
        $user_id,
        $data['coin_symbol'] ?? '',
        $data['amount'] ?? 0,
        $data['current_price'] ?? 0
    );
}
elseif ($action === 'convert' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $transaction->convert(
        $user_id,
        $data['from_coin'] ?? '',
        $data['to_coin'] ?? '',
        $data['amount'] ?? 0,
        $data['exchange_rate'] ?? 0
    );
}
elseif ($action === 'history') {
    $page = $_GET['page'] ?? 1;
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    $transactions = $transaction->getUserTransactions($user_id, $limit, $offset);
    $response = ['success' => true, 'transactions' => $transactions];
}
elseif ($action === 'details' && isset($_GET['id'])) {
    $tx = $transaction->getTransactionById($_GET['id'], $user_id);
    if ($tx) {
        $response = ['success' => true, 'transaction' => $tx];
    } else {
        $response = ['success' => false, 'message' => 'المعاملة غير موجودة'];
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
