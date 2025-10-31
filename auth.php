<?php
require_once 'config.php';
require_once 'classes/User.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';
$user = new User($pdo);
$response = ['success' => false, 'message' => 'إجراء غير معروف'];

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    $response = $user->register(
        $data['email'] ?? '',
        $data['password'] ?? '',
        $data['full_name'] ?? '',
        $data['phone'] ?? ''
    );
} 
elseif ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    $response = $user->login(
        $data['email'] ?? '',
        $data['password'] ?? ''
    );
}
elseif ($action === 'logout') {
    $response = $user->logout();
}
elseif ($action === 'is-admin') {
    $response = [
        'success' => true,
        'is_admin' => !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true
    ];
}
elseif ($action === 'profile' && isset($_SESSION['user_id'])) {
    $response = [
        'success' => true,
        'user' => $user->getUserById($_SESSION['user_id'])
    ];
}
elseif ($action === 'update-profile' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $response = $user->updateProfile($_SESSION['user_id'], $data);
}
elseif ($action === 'change-password' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    $response = $user->changePassword(
        $_SESSION['user_id'],
        $data['old_password'] ?? '',
        $data['new_password'] ?? ''
    );
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
