<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('INSTALLATION', true);
require_once 'config.php';
require_once 'database.php';
require_once 'classes/User.php';

$step = $_GET['step'] ?? 'check';
$message = '';
$error = '';

if ($step === 'check') {
    $requirements = [
        'PHP Version' => version_compare(PHP_VERSION, '7.4.0') >= 0,
        'MySQL' => extension_loaded('pdo_mysql'),
        'cURL' => extension_loaded('curl'),
        'JSON' => extension_loaded('json'),
        'Session' => extension_loaded('session'),
        'OpenSSL' => extension_loaded('openssl'),
    ];
    
    $all_passed = array_reduce($requirements, fn($carry, $item) => $carry && $item, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 'admin') {
        try {
            $user = new User($pdo);
            $result = $user->register(
                $_POST['email'],
                $_POST['password'],
                $_POST['full_name'],
                $_POST['phone'] ?? ''
            );
            
            if ($result['success']) {
                $stmt = $pdo->prepare("UPDATE users SET is_admin = 1, kyc_status = 'verified' WHERE id = ?");
                $stmt->execute([$result['user_id']]);
                
                $message = 'تم إنشاء حساب الإدارة بنجاح! 🎉';
                $step = 'complete';
            } else {
                $error = $result['message'];
            }
        } catch (Exception $e) {
            $error = 'خطأ: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تثبيت المنصة</title>
    <style>
        :root {
            --accent: #3a86ff;
            --bg: #0f172a;
            --card: #1e293b;
            --text: #f8fafc;
            --muted: #94a3b8;
            --success: #4ade80;
            --danger: #f87171;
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .container {
            max-width: 600px;
            width: 100%;
        }
        .card {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        h1 {
            text-align: center;
            margin-bottom: 2rem;
            font-size: 2rem;
        }
        .requirement {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: rgba(148, 163, 184, 0.08);
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }
        .requirement.pass {
            border-left: 3px solid var(--success);
        }
        .requirement.fail {
            border-left: 3px solid var(--danger);
        }
        .status {
            font-weight: 700;
        }
        .status.pass {
            color: var(--success);
        }
        .status.fail {
            color: var(--danger);
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.5);
            color: inherit;
            font: inherit;
        }
        button {
            width: 100%;
            padding: 0.85rem;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font: inherit;
        }
        button:hover {
            opacity: 0.9;
        }
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .message.success {
            background: rgba(74, 222, 128, 0.1);
            color: var(--success);
            border: 1px solid var(--success);
        }
        .message.error {
            background: rgba(248, 113, 113, 0.1);
            color: var(--danger);
            border: 1px solid var(--danger);
        }
        .progress {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }
        .progress-item {
            flex: 1;
            height: 4px;
            background: rgba(148, 163, 184, 0.2);
            border-radius: 2px;
        }
        .progress-item.active {
            background: var(--accent);
        }
        .step-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>🚀 تثبيت المنصة</h1>
            
            <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($step === 'check'): ?>
                <div class="progress">
                    <div class="progress-item active"></div>
                    <div class="progress-item"></div>
                    <div class="progress-item"></div>
                </div>
                
                <div class="step-title">✅ التحقق من المتطلبات</div>
                
                <?php foreach ($requirements as $name => $status): ?>
                <div class="requirement <?php echo $status ? 'pass' : 'fail'; ?>">
                    <span><?php echo $name; ?></span>
                    <span class="status <?php echo $status ? 'pass' : 'fail'; ?>">
                        <?php echo $status ? '✓ موجود' : '✗ غير موجود'; ?>
                    </span>
                </div>
                <?php endforeach; ?>
                
                <?php if ($all_passed): ?>
                <a href="?step=database" style="display: block; margin-top: 2rem;">
                    <button>التالي: قاعدة البيانات →</button>
                </a>
                <?php else: ?>
                <div class="message error" style="margin-top: 2rem;">
                    يجب توفير جميع المتطلبات قبل المتابعة
                </div>
                <?php endif; ?>

            <?php elseif ($step === 'database'): ?>
                <div class="progress">
                    <div class="progress-item active"></div>
                    <div class="progress-item active"></div>
                    <div class="progress-item"></div>
                </div>
                
                <div class="step-title">📊 قاعدة البيانات</div>
                <div class="message success">✓ تم إنشاء قاعدة البيانات بنجاح</div>
                
                <a href="?step=admin">
                    <button>التالي: إنشاء حساب الإدارة →</button>
                </a>

            <?php elseif ($step === 'admin'): ?>
                <div class="progress">
                    <div class="progress-item active"></div>
                    <div class="progress-item active"></div>
                    <div class="progress-item active"></div>
                </div>
                
                <div class="step-title">👨‍💼 إنشاء حساب الإدارة</div>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="full_name">الاسم الكامل</label>
                        <input type="text" id="full_name" name="full_name" required placeholder="مثال: علي محمد">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" required placeholder="admin@cryptoplatform.local">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">رقم الهاتف</label>
                        <input type="tel" id="phone" name="phone" placeholder="+966501234567">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" required minlength="8" placeholder="كلمة مرور آمنة">
                    </div>
                    
                    <button type="submit">إنشاء الحساب وإنهاء التثبيت 🎉</button>
                </form>

            <?php elseif ($step === 'complete'): ?>
                <div class="progress">
                    <div class="progress-item active"></div>
                    <div class="progress-item active"></div>
                    <div class="progress-item active"></div>
                </div>
                
                <div class="step-title">🎉 اكتمل التثبيت!</div>
                <div class="message success">
                    تم إعداد المنصة بنجاح<br>
                    يمكنك الآن تسجيل الدخول كمسؤول
                </div>
                
                <a href="/" style="display: block; margin-top: 2rem;">
                    <button>ذهاب للصفحة الرئيسية →</button>
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
