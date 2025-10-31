<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب - منصة العملات الرقمية</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #3a86ff;
            --bg: #0f172a;
            --card: #1e293b;
            --text: #f8fafc;
            --muted: #94a3b8;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Cairo", sans-serif;
            background: radial-gradient(120% 120% at 50% 0%, rgba(58, 134, 255, 0.22), transparent 45%), var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .container {
            width: 100%;
            max-width: 450px;
        }
        .card {
            background: var(--card);
            border-radius: 24px;
            padding: 2.5rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
            font-size: 2rem;
            font-weight: 700;
        }
        .logo span {
            display: inline-flex;
            width: 56px;
            height: 56px;
            border-radius: 20px;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--accent), #00b4d8);
            color: white;
        }
        h1 {
            text-align: center;
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
        }
        .subtitle {
            text-align: center;
            color: var(--muted);
            margin-bottom: 2rem;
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
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.6);
            color: inherit;
            font: inherit;
            transition: border-color 0.2s;
        }
        input:focus {
            outline: none;
            border-color: var(--accent);
        }
        button {
            width: 100%;
            padding: 0.85rem;
            border: none;
            border-radius: 12px;
            background: var(--accent);
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
            font: inherit;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .error {
            background: rgba(248, 113, 113, 0.1);
            border: 1px solid #f87171;
            color: #fca5a5;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
        }
        .success {
            background: rgba(74, 222, 128, 0.1);
            border: 1px solid #4ade80;
            color: #86efac;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
        }
        .footer {
            text-align: center;
            margin-top: 1.5rem;
            color: var(--muted);
        }
        .footer a {
            color: var(--accent);
            text-decoration: none;
        }
        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="logo">
                <span>₿</span>
                <span>نبضة التشفير</span>
            </div>
            <h1>إنشاء حساب جديد</h1>
            <p class="subtitle">ابدأ رحلتك في عالم التشفير</p>

            <div id="message"></div>

            <form onsubmit="handleRegister(event)">
                <div class="form-group">
                    <label for="full_name">الاسم الكامل</label>
                    <input type="text" id="full_name" required>
                </div>
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" required>
                </div>
                <div class="form-group">
                    <label for="phone">رقم الهاتف</label>
                    <input type="tel" id="phone">
                </div>
                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input type="password" id="password" required minlength="8">
                </div>
                <div class="form-group">
                    <label for="password_confirm">تأكيد كلمة المرور</label>
                    <input type="password" id="password_confirm" required minlength="8">
                </div>
                <button type="submit">إنشاء الحساب</button>
            </form>

            <div class="footer">
                لديك حساب بالفعل؟ <a href="login.php">سجل دخول</a>
            </div>
        </div>
    </div>

    <script>
        async function handleRegister(e) {
            e.preventDefault();
            const full_name = document.getElementById('full_name').value;
            const email = document.getElementById('email').value;
            const phone = document.getElementById('phone').value;
            const password = document.getElementById('password').value;
            const password_confirm = document.getElementById('password_confirm').value;
            const messageEl = document.getElementById('message');

            if (password !== password_confirm) {
                messageEl.innerHTML = '<div class="error">✗ كلمات المرور غير متطابقة</div>';
                return;
            }

            try {
                const res = await fetch('auth.php?action=register', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({full_name, email, phone, password})
                });
                const data = await res.json();

                if (data.success) {
                    messageEl.innerHTML = '<div class="success">✓ ' + data.message + '</div>';
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 1000);
                } else {
                    messageEl.innerHTML = '<div class="error">✗ ' + data.message + '</div>';
                }
            } catch (err) {
                messageEl.innerHTML = '<div class="error">✗ خطأ في الاتصال</div>';
            }
        }
    </script>
</body>
</html>
