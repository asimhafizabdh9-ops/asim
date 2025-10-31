<?php
require_once 'config.php';
require_once 'classes/Admin.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$admin = new Admin($pdo);

if (!$admin->isAdmin($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'بدون صلاحيات']);
    exit;
}

$action = $_GET['action'] ?? '';
$response = ['success' => false, 'message' => 'إجراء غير معروف'];

if ($action === 'metrics') {
    $response = ['success' => true, 'metrics' => $admin->getSystemMetrics()];
}
elseif ($action === 'users') {
    $page = $_GET['page'] ?? 1;
    $users = $admin->getAllUsers($page, 20);
    $response = ['success' => true, 'users' => $users];
}
elseif ($action === 'user-details' && isset($_GET['user_id'])) {
    $user = $admin->getUserDetails($_GET['user_id']);
    if ($user) {
        $response = ['success' => true, 'user' => $user];
    } else {
        $response = ['success' => false, 'message' => 'المستخدم غير موجود'];
    }
}
elseif ($action === 'approve-kyc' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $admin->approveKYC($data['user_id'] ?? 0, $data['notes'] ?? '');
}
elseif ($action === 'reject-kyc' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $admin->rejectKYC($data['user_id'] ?? 0, $data['reason'] ?? '');
}
elseif ($action === 'suspend-user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $admin->suspendUser($data['user_id'] ?? 0, $data['reason'] ?? '');
}
elseif ($action === 'unsuspend-user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $admin->unsuspendUser($data['user_id'] ?? 0);
}
elseif ($action === 'audit-logs') {
    $limit = $_GET['limit'] ?? 100;
    $offset = $_GET['offset'] ?? 0;
    $logs = $admin->getAuditLogs($limit, $offset);
    $response = ['success' => true, 'logs' => $logs];
}
elseif ($action === 'transactions') {
    $page = $_GET['page'] ?? 1;
    $transactions = $admin->getAllTransactions($page, 50);
    $response = ['success' => true, 'transactions' => $transactions];
}
elseif ($action === 'pending-transactions') {
    $transactions = $admin->getPendingTransactions();
    $response = ['success' => true, 'transactions' => $transactions];
}
elseif ($action === 'confirm-transaction' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $admin->confirmTransaction($data['transaction_id'] ?? 0, $data['tx_hash'] ?? '');
}
elseif ($action === 'set-fees' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $admin->setFees(
        $data['fee_type'] ?? '',
        $data['from_coin'] ?? '',
        $data['to_coin'] ?? '',
        $data['percentage'] ?? 0,
        $data['fixed_amount'] ?? 0,
        $data['min_fee'] ?? 0,
        $data['max_fee'] ?? 0
    );
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
