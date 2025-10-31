<?php
require_once 'config.php';
require_once 'classes/Wallet.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$action = $_GET['action'] ?? '';
$wallet = new Wallet($pdo);
$user_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => 'إجراء غير معروف'];

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $wallet->createWallet(
        $user_id,
        $data['coin_symbol'] ?? '',
        $data['wallet_type'] ?? 'hot'
    );
}
elseif ($action === 'list') {
    $wallet_type = $_GET['type'] ?? null;
    $wallets = $wallet->getUserWallets($user_id, $wallet_type);
    $response = ['success' => true, 'wallets' => $wallets];
}
elseif ($action === 'balance' && isset($_GET['wallet_id'])) {
    $balance = $wallet->getWalletBalance($_GET['wallet_id']);
    $response = ['success' => true, 'balance' => $balance];
}
elseif ($action === 'transfer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $wallet->transferBetweenWallets(
        $data['from_wallet_id'] ?? 0,
        $data['to_wallet_id'] ?? 0,
        $data['amount'] ?? 0,
        $data['fee'] ?? 0
    );
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
