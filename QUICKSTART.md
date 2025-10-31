# البدء السريع 🚀

## الخطوة 1: النسخ والتثبيت

```bash
# انسخ المشروع في مجلد XAMPP
cp -r "Cryptocurrency platfomr" "C:/xampp/htdocs/"

# أو عبر الماك/لينكس
cp -r "Cryptocurrency platfomr" ~/xampp/htdocs/
```

## الخطوة 2: تشغيل الخوادم

### Apache و MySQL
```bash
# افتح XAMPP Control Panel
# اضغط Start بجانب Apache
# اضغط Start بجانب MySQL
```

### PHP Server (اختياري)
```bash
cd "C:/xampp/htdocs/Cryptocurrency platfomr"
php -S 127.0.0.1:8000
```

### WebSocket Server (اختياري)
```bash
cd "C:/xampp/htdocs/Cryptocurrency platfomr"
php websocket_server.php
```

## الخطوة 3: الوصول للمنصة

```
http://localhost/Cryptocurrency%20platfomr/
```

## الخطوة 4: إنشاء حساب

1. اضغط "سجل الآن"
2. ملء البيانات
3. تأكيد البريد الإلكتروني
4. دخول المنصة

## الخطوة 5: إنشاء إدارة (اختياري)

```sql
-- افتح phpMyAdmin
-- http://localhost/phpmyadmin

-- اختر قاعدة crypto_platform
-- اختر جدول users
-- عدّل صفك (اجعل is_admin = 1)
```

---

## الواجهات الرئيسية

| الرابط | الوصف |
|--------|-------|
| `/` | الصفحة الرئيسية |
| `/login.php` | تسجيل الدخول |
| `/register.php` | التسجيل الجديد |
| `/dashboard.php` | لوحة المستخدم |
| `/admin.php` | لوحة الإدارة |
| `/mobile.php` | الجوال |
| `/reports.php` | التقارير |

---

## ملفات التكوين المهمة

```php
config.php         // إعدادات قاعدة البيانات
database.php       // إنشاء الجداول
security.php       // دوال الأمان
error_handler.php  // معالجة الأخطاء
.htaccess          // قواعد Apache
```

---

## الفئات الرئيسية

```php
User.php          // إدارة المستخدمين
Wallet.php        // إدارة المحافظ
Transaction.php   // إدارة المعاملات
Admin.php         // وظائف الإدارة
Withdrawal.php    // السحب والإيداع
Referral.php      // نظام الإحالات
Analytics.php     // التحليلات
Cache.php         // تخزين مؤقت
```

---

## APIs المتاحة

```
POST   auth.php?action=register
POST   auth.php?action=login
POST   api_wallet.php?action=create
GET    api_wallet.php?action=list
POST   api_transaction.php?action=buy
POST   api_transaction.php?action=sell
GET    api_admin.php?action=metrics
```

---

## نصائح مهمة ⚠️

1. **غيّر `JWT_SECRET`** في الإنتاج
2. **فعّل HTTPS** دائماً
3. **عيّن قيم ضخمة** للعمولات الأولى
4. **احتفظ بنسخة احتياطية** من قاعدة البيانات
5. **راقب السجلات** بانتظام

---

## استكشاف الأخطاء

### خطأ 500
```
افحص error.log في مجلد المشروع
تأكد من صلاحيات الملفات
```

### خطأ قاعدة البيانات
```
تحقق من MySQL يعمل
تحقق من بيانات الاتصال في config.php
```

### آسف، خطأ المصادقة
```
امسح الـ Cookies
أعد محاولة التسجيل
```

---

## الدعم 📞

- البريد: admin@cryptoplatform.local
- الموقع: نبضة التشفير
- النسخة: 2.0

---

**ابدأ الآن وابدأ التداول! 🎉**
