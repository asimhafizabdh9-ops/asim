<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'config.php';
require_once 'database.php';
require_once 'classes/TimeSeries.php';
require_once 'classes/DistributedStorage.php';
require_once 'classes/Encryption.php';
require_once 'classes/BackupScheduler.php';
require_once 'classes/KYCVerification.php';
require_once 'classes/AMLCompliance.php';
require_once 'classes/CFTCompliance.php';

$action = $_GET['action'] ?? 'dashboard';
$logs = [];
$status = [];
$error = '';

function log_activation($message) {
    global $logs;
    $timestamp = date('Y-m-d H:i:s');
    $logs[] = "[{$timestamp}] {$message}";
}

if ($action === 'activate_all') {
    try {
        global $pdo;
        
        log_activation('🚀 بدء تفعيل الأنظمة المتقدمة...');
        
        initDatabase($pdo);
        log_activation('✓ تم تهيئة قاعدة البيانات');
        
        $timeSeries = new TimeSeries($pdo);
        log_activation('✓ تم تفعيل نظام TimeSeries');
        
        $storage = new DistributedStorage($pdo);
        log_activation('✓ تم تفعيل نظام DistributedStorage');
        
        $encryption = new Encryption($pdo);
        log_activation('✓ تم تفعيل نظام التشفير المتقدم');
        
        $backup = new BackupScheduler($pdo);
        log_activation('✓ تم تفعيل نظام BackupScheduler');
        
        $kyc = new KYCVerification($pdo);
        log_activation('✓ تم تفعيل نظام KYC');
        
        $aml = new AMLCompliance($pdo);
        log_activation('✓ تم تفعيل نظام AML');
        
        $cft = new CFTCompliance($pdo);
        log_activation('✓ تم تفعيل نظام CFT');
        
        $status['timeseries'] = 'active';
        $status['distributed_storage'] = 'active';
        $status['encryption'] = 'active';
        $status['backup'] = 'active';
        $status['kyc'] = 'active';
        $status['aml'] = 'active';
        $status['cft'] = 'active';
        
        log_activation('✓ تم تفعيل جميع الأنظمة بنجاح! 🎉');
        $_SESSION['activation_status'] = $status;
        $_SESSION['activation_logs'] = $logs;
        
    } catch (Exception $e) {
        $error = 'خطأ: ' . $e->getMessage();
        log_activation('✗ خطأ: ' . $e->getMessage());
    }
}

if ($action === 'backup_now') {
    try {
        global $pdo;
        $backup = new BackupScheduler($pdo);
        $result = $backup->executeBackup('manual');
        log_activation('✓ تم إنشاء نسخة احتياطية: ' . $result);
    } catch (Exception $e) {
        $error = 'خطأ في النسخة الاحتياطية: ' . $e->getMessage();
    }
}

if ($action === 'test_encryption') {
    try {
        global $pdo;
        $encryption = new Encryption($pdo);
        $testData = 'بيانات اختبار التشفير';
        $encrypted = $encryption->encryptData($testData);
        $decrypted = $encryption->decryptData($encrypted);
        
        if ($decrypted === $testData) {
            log_activation('✓ تم اختبار التشفير بنجاح');
        } else {
            $error = 'فشل اختبار التشفير';
        }
    } catch (Exception $e) {
        $error = 'خطأ في الاختبار: ' . $e->getMessage();
    }
}

if (isset($_SESSION['activation_logs'])) {
    $logs = $_SESSION['activation_logs'];
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفعيل الأنظمة المتقدمة</title>
    <style>
        :root {
            --accent: #3a86ff;
            --bg: #0f172a;
            --card: #1e293b;
            --text: #f8fafc;
            --muted: #94a3b8;
            --success: #4ade80;
            --danger: #f87171;
            --warning: #facc15;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Cairo", sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 2rem;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            text-align: center;
            margin-bottom: 3rem;
            font-size: 2.5rem;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .card {
            background: var(--card);
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .system-item {
            background: rgba(148, 163, 184, 0.08);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--muted);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .system-item.active {
            border-left-color: var(--success);
            background: rgba(74, 222, 128, 0.08);
        }
        .system-name {
            font-weight: 600;
        }
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-badge.active {
            background: rgba(74, 222, 128, 0.2);
            color: var(--success);
        }
        .status-badge.inactive {
            background: rgba(248, 113, 113, 0.2);
            color: var(--danger);
        }
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        button {
            flex: 1;
            min-width: 150px;
            padding: 1rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font: inherit;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: var(--accent);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(58, 134, 255, 0.25);
        }
        .btn-success {
            background: var(--success);
            color: white;
        }
        .btn-success:hover {
            opacity: 0.9;
        }
        .logs {
            background: rgba(15, 23, 42, 0.5);
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
            max-height: 500px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        .log-line {
            padding: 0.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            color: var(--muted);
        }
        .log-line.success {
            color: var(--success);
        }
        .log-line.error {
            color: var(--danger);
        }
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .message.error {
            background: rgba(248, 113, 113, 0.1);
            color: var(--danger);
            border: 1px solid var(--danger);
        }
        .message.success {
            background: rgba(74, 222, 128, 0.1);
            color: var(--success);
            border: 1px solid var(--success);
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        .stat {
            background: rgba(148, 163, 184, 0.08);
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
        }
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent);
        }
        .stat-label {
            color: var(--muted);
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>⚙️ لوحة تفعيل الأنظمة المتقدمة</h1>
        
        <?php if ($error): ?>
        <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="grid">
            <div class="card">
                <h2>📊 الأنظمة المتقدمة</h2>
                
                <div class="system-item <?php echo isset($status['timeseries']) && $status['timeseries'] === 'active' ? 'active' : ''; ?>">
                    <span class="system-name">TimeSeries - تسلسل زمني</span>
                    <span class="status-badge <?php echo isset($status['timeseries']) && $status['timeseries'] === 'active' ? 'active' : 'inactive'; ?>">
                        <?php echo isset($status['timeseries']) && $status['timeseries'] === 'active' ? '✓ نشط' : '○ غير نشط'; ?>
                    </span>
                </div>
                
                <div class="system-item <?php echo isset($status['distributed_storage']) && $status['distributed_storage'] === 'active' ? 'active' : ''; ?>">
                    <span class="system-name">DistributedStorage - التخزين الموزع</span>
                    <span class="status-badge <?php echo isset($status['distributed_storage']) && $status['distributed_storage'] === 'active' ? 'active' : 'inactive'; ?>">
                        <?php echo isset($status['distributed_storage']) && $status['distributed_storage'] === 'active' ? '✓ نشط' : '○ غير نشط'; ?>
                    </span>
                </div>
                
                <div class="system-item <?php echo isset($status['encryption']) && $status['encryption'] === 'active' ? 'active' : ''; ?>">
                    <span class="system-name">Encryption - التشفير المتقدم</span>
                    <span class="status-badge <?php echo isset($status['encryption']) && $status['encryption'] === 'active' ? 'active' : 'inactive'; ?>">
                        <?php echo isset($status['encryption']) && $status['encryption'] === 'active' ? '✓ نشط' : '○ غير نشط'; ?>
                    </span>
                </div>
                
                <div class="system-item <?php echo isset($status['backup']) && $status['backup'] === 'active' ? 'active' : ''; ?>">
                    <span class="system-name">BackupScheduler - جدولة النسخ</span>
                    <span class="status-badge <?php echo isset($status['backup']) && $status['backup'] === 'active' ? 'active' : 'inactive'; ?>">
                        <?php echo isset($status['backup']) && $status['backup'] === 'active' ? '✓ نشط' : '○ غير نشط'; ?>
                    </span>
                </div>
                
                <div class="system-item <?php echo isset($status['kyc']) && $status['kyc'] === 'active' ? 'active' : ''; ?>">
                    <span class="system-name">KYC - معرفة العميل</span>
                    <span class="status-badge <?php echo isset($status['kyc']) && $status['kyc'] === 'active' ? 'active' : 'inactive'; ?>">
                        <?php echo isset($status['kyc']) && $status['kyc'] === 'active' ? '✓ نشط' : '○ غير نشط'; ?>
                    </span>
                </div>
                
                <div class="system-item <?php echo isset($status['aml']) && $status['aml'] === 'active' ? 'active' : ''; ?>">
                    <span class="system-name">AML - مكافحة غسيل الأموال</span>
                    <span class="status-badge <?php echo isset($status['aml']) && $status['aml'] === 'active' ? 'active' : 'inactive'; ?>">
                        <?php echo isset($status['aml']) && $status['aml'] === 'active' ? '✓ نشط' : '○ غير نشط'; ?>
                    </span>
                </div>
                
                <div class="system-item <?php echo isset($status['cft']) && $status['cft'] === 'active' ? 'active' : ''; ?>">
                    <span class="system-name">CFT - تمويل الإرهاب</span>
                    <span class="status-badge <?php echo isset($status['cft']) && $status['cft'] === 'active' ? 'active' : 'inactive'; ?>">
                        <?php echo isset($status['cft']) && $status['cft'] === 'active' ? '✓ نشط' : '○ غير نشط'; ?>
                    </span>
                </div>
                
                <div class="action-buttons">
                    <a href="?action=activate_all" style="text-decoration: none;">
                        <button class="btn-primary">🚀 تفعيل جميع الأنظمة</button>
                    </a>
                    <a href="?action=backup_now" style="text-decoration: none;">
                        <button class="btn-success">💾 نسخة احتياطية الآن</button>
                    </a>
                    <a href="?action=test_encryption" style="text-decoration: none;">
                        <button class="btn-success">🔐 اختبار التشفير</button>
                    </a>
                </div>
            </div>
            
            <div class="card">
                <h2>📋 السجلات</h2>
                <div class="logs">
                    <?php if (empty($logs)): ?>
                    <div class="log-line" style="color: var(--muted);">انقر على "تفعيل جميع الأنظمة" لبدء العملية...</div>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                        <div class="log-line <?php echo strpos($log, '✓') !== false ? 'success' : (strpos($log, '✗') !== false ? 'error' : ''); ?>">
                            <?php echo htmlspecialchars($log); ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php if (!empty($status)): ?>
        <div class="stats">
            <div class="stat">
                <div class="stat-value"><?php echo count(array_filter($status, fn($s) => $s === 'active')); ?>/7</div>
                <div class="stat-label">أنظمة نشطة</div>
            </div>
            <div class="stat">
                <div class="stat-value"><?php echo count($logs); ?></div>
                <div class="stat-label">إجراءات</div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
