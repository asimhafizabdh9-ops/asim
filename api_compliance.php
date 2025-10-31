<?php
require_once 'config.php';
require_once 'security.php';
require_once 'classes/KYCVerification.php';
require_once 'classes/AMLCompliance.php';
require_once 'classes/CFTCompliance.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$path = isset($_GET['action']) ? $_GET['action'] : '';

$response = ['success' => false, 'message' => 'Invalid request'];

try {
    if (!isAuthenticated()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'غير مصرح']);
        exit;
    }
    
    $kyc = new KYCVerification($pdo);
    $aml = new AMLCompliance($pdo);
    $cft = new CFTCompliance($pdo);
    
    switch ($path) {
        case 'kyc_initiate':
            if ($method !== 'POST') break;
            
            $data = json_decode(file_get_contents('php://input'), true);
            $user_id = $_SESSION['user_id'];
            
            $kyc_id = $kyc->initiateKYCProcess($user_id, $data);
            if ($kyc_id) {
                $response = [
                    'success' => true,
                    'message' => 'تم بدء عملية التحقق من الهوية',
                    'kyc_id' => $kyc_id
                ];
            }
            break;
            
        case 'kyc_upload_document':
            if ($method !== 'POST') break;
            
            if (!isset($_FILES['document']) || !isset($_POST['kyc_app_id']) || !isset($_POST['document_type'])) {
                $response = ['success' => false, 'message' => 'معاملات مفقودة'];
                break;
            }
            
            $result = $kyc->uploadDocument(
                $_SESSION['user_id'],
                $_POST['kyc_app_id'],
                $_POST['document_type'],
                $_FILES['document']
            );
            
            $response = $result;
            break;
            
        case 'kyc_status':
            if ($method !== 'GET') break;
            
            $status = $kyc->getKYCStatus($_SESSION['user_id']);
            $response = [
                'success' => true,
                'kyc_status' => $status
            ];
            break;
            
        case 'aml_analyze':
            if ($method !== 'POST') break;
            if (!requireAdmin($_SESSION['user_id'], $pdo)) break;
            
            $data = json_decode(file_get_contents('php://input'), true);
            $analysis = $aml->analyzeTransaction($data);
            
            $response = [
                'success' => true,
                'analysis' => $analysis
            ];
            break;
            
        case 'aml_freeze_account':
            if ($method !== 'POST') break;
            if (!is_admin($_SESSION['user_id'], $pdo)) break;
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            $result = $aml->freezeUserAccount(
                $data['user_id'],
                $data['reason'],
                $_SESSION['user_id']
            );
            
            $response = [
                'success' => $result,
                'message' => $result ? 'تم تجميد الحساب' : 'فشل التجميد'
            ];
            break;
            
        case 'aml_pending_reports':
            if ($method !== 'GET') break;
            if (!is_admin($_SESSION['user_id'], $pdo)) break;
            
            $reports = $aml->getPendingReports();
            $response = [
                'success' => true,
                'reports' => $reports
            ];
            break;
            
        case 'cft_screen':
            if ($method !== 'POST') break;
            if (!is_admin($_SESSION['user_id'], $pdo)) break;
            
            $data = json_decode(file_get_contents('php://input'), true);
            $screening = $cft->screenTransaction($data['user_id'], $data['transaction']);
            
            $response = [
                'success' => true,
                'screening' => $screening
            ];
            break;
            
        case 'cft_investigate':
            if ($method !== 'POST') break;
            if (!is_admin($_SESSION['user_id'], $pdo)) break;
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            $inv_id = $cft->investigateUser(
                $data['user_id'],
                $data['reason'],
                $_SESSION['user_id']
            );
            
            $response = [
                'success' => (bool)$inv_id,
                'investigation_id' => $inv_id
            ];
            break;
            
        case 'cft_blocked_transactions':
            if ($method !== 'GET') break;
            if (!is_admin($_SESSION['user_id'], $pdo)) break;
            
            $blocked = $cft->getBlockedTransactions();
            $response = [
                'success' => true,
                'blocked_transactions' => $blocked
            ];
            break;
            
        case 'cft_investigations':
            if ($method !== 'GET') break;
            if (!is_admin($_SESSION['user_id'], $pdo)) break;
            
            $investigations = $cft->getOngoingInvestigations();
            $response = [
                'success' => true,
                'investigations' => $investigations
            ];
            break;
    }
    
} catch (Exception $e) {
    error_log("خطأ في API الامتثال: " . $e->getMessage());
    $response = ['success' => false, 'message' => 'خطأ في الخادم'];
}

echo json_encode($response);
?>
