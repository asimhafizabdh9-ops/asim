# دليل الإعداد التفصيلي 🔧

## الخطوة 1: التحضيرات

### تثبيت XAMPP
1. حمّل XAMPP من [apache-friends.org](https://www.apachefriends.org/)
2. اتبع التعليمات التثبيت
3. تأكد من تثبيت PHP و MySQL

### التحقق من التثبيت
```bash
php -v
mysql -u root
```

## الخطوة 2: نسخ المشروع

```bash
# اذهب لمجلد XAMPP
cd C:\xampp\htdocs

# انسخ مجلد المشروع هنا أو أنشئ رابط رمزي
# يجب أن يكون المسار كالتالي:
# C:\xampp\htdocs\Cryptocurrency platfomr\
```

## الخطوة 3: إعدادات قاعدة البيانات

تعديل `config.php` إذا لزم الأمر:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // اسم المستخدم
define('DB_PASS', '');              // كلمة المرور (فارغة افتراضياً)
define('DB_NAME', 'crypto_platform');
define('DB_PORT', 3306);
```

## الخطوة 4: تشغيل الخادم

### طريقة 1: XAMPP Control Panel
1. افتح `xampp-control.exe`
2. اضغط "Start" بجانب Apache
3. اضغط "Start" بجانب MySQL

### طريقة 2: سطر الأوامر
```bash
# تشغيل PHP Server
cd "C:\xampp\htdocs\Cryptocurrency platfomr"
php -S 127.0.0.1:8000
```

## الخطوة 5: الوصول للمنصة

### عبر XAMPP:
```
http://localhost/Cryptocurrency%20platfomr/
```

### عبر PHP Server:
```
http://127.0.0.1:8000/
```

## الخطوة 6: إنشاء حساب إداري

### الطريقة اليدوية:
1. سجّل حساب عادي أولاً
2. اتصل بقاعدة البيانات:

```sql
UPDATE users 
SET is_admin = TRUE, kyc_status = 'verified' 
WHERE email = 'your-email@example.com';
```

### عبر phpMyAdmin:
1. افتح `http://localhost/phpmyadmin`
2. اختر قاعدة بيانات `crypto_platform`
3. اختر جدول `users`
4. عدّل صف المستخدم وعيّن:
   - `is_admin` = 1
   - `kyc_status` = 'verified'

## الخطوة 7: التحقق من التثبيت

### الصفحات المهمة للاختبار:
```
✓ http://localhost/Cryptocurrency%20platfomr/       (الرئيسية)
✓ http://localhost/Cryptocurrency%20platfomr/register.php  (التسجيل)
✓ http://localhost/Cryptocurrency%20platfomr/login.php     (الدخول)
✓ http://localhost/Cryptocurrency%20platfomr/dashboard.php (لوحة المستخدم)
✓ http://localhost/Cryptocurrency%20platfomr/admin.php     (لوحة الإدارة)
```

## استكشاف الأخطاء 🔍

### خطأ: "تعذر الاتصال بقاعدة البيانات"
- تحقق من تشغيل MySQL
- تحقق من بيانات الاتصال في `config.php`

### خطأ: "الملف غير موجود"
- تأكد من مسار المشروع الصحيح
- استخدم `%20` بدلاً من الفراغ في الرابط

### خطأ: "كلمة مرور غير صحيحة"
- تحقق من كلمة المرور في قاعدة البيانات (مشفرة)
- جرّب إعادة تعيين كلمة المرور

### خطأ: "غير مصرح" في لوحة الإدارة
- تأكد من تعيين `is_admin = 1` للمستخدم

## تكوين متقدم 🔐

### تغيير مفتاح JWT:
في `config.php`:
```php
define('JWT_SECRET', 'your_jwt_secret_key_change_in_production');
```

### تفعيل وضع الإنتاج:
```php
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('error_log', '/path/to/error.log');
```

## النسخ الاحتياطية 💾

### نسخ قاعدة البيانات:
```bash
# Export
mysqldump -u root -p crypto_platform > backup.sql

# Import
mysql -u root -p crypto_platform < backup.sql
```

## الأداء والتحسينات 🚀

### تفعيل caching:
- استخدام Redis (اختياري)
- تخزين مؤقت للأسعار

### تحسين قاعدة البيانات:
```sql
CREATE INDEX idx_user_id ON transactions(user_id);
CREATE INDEX idx_wallet_user ON wallets(user_id);
CREATE INDEX idx_status ON transactions(status);
```

---

**ملاحظة:** احفظ كلمة مرور المسؤول في مكان آمن!
