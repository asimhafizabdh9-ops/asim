<?php
require_once 'config.php';
require_once 'security.php';
require_once 'classes/Withdrawal.php';
require_once 'classes/Cache.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$cache = new Cache();
$withdrawal = new Withdrawal($pdo, $cache);
$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$response = ['success' => false, 'message' => 'إجراء غير معروف'];

if ($action === 'request' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    $response = $withdrawal->requestWithdrawal(
        $user_id,
        $data['wallet_id'] ?? 0,
        $data['amount'] ?? 0,
        $data['to_address'] ?? ''
    );
}
elseif ($action === 'history') {
    $limit = $_GET['limit'] ?? 20;
    $withdrawals = $withdrawal->getUserWithdrawals($user_id, $limit);
    $response = ['success' => true, 'withdrawals' => $withdrawals];
}
elseif ($action === 'deposits-history') {
    $limit = $_GET['limit'] ?? 20;
    $deposits = $withdrawal->getUserDeposits($user_id, $limit);
    $response = ['success' => true, 'deposits' => $deposits];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
