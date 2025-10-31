# منصة التشفير المتقدمة - ميزات متقدمة

## نظرة عامة

تم تطوير 7 أنظمة متقدمة لمنصة التشفير لتلبي معايير الأمان والامتثال العالمية.

---

## 1. التكامل مع TimescaleDB (سلاسل زمنية)

### الميزات:
- تسجيل بيانات السوق التاريخية
- تحليل أداء التداول للمستخدم
- مقاييس مجمعة بالساعة
- إحصائيات حجم المنصة

### الفئات:
```php
require_once 'classes/TimeSeries.php';
$timeseries = new TimeSeries($pdo);
```

### الجداول:
- `market_prices_timeseries`: بيانات الأسعار التاريخية
- `user_trading_metrics`: مقاييس تداول المستخدم

### الاستخدام:
```php
// تسجيل بيانات السوق
$timeseries->recordMarketData('bitcoin', 'BTC', 'Bitcoin', 42000, 820000000, 25000000, 2.5);

// جلب السجل التاريخي
$history = $timeseries->getMarketDataHistory('BTC', 30);

// الحصول على بيانات مجمعة
$aggregated = $timeseries->getAggregatedMarketData('BTC', 'HOUR', 30);

// جلب تحليلات المستخدم
$analytics = $timeseries->getUserTradingAnalytics($user_id, 30);
```

---

## 2. نظام التخزين الموزع

### الميزات:
- نسخ احتياطية تلقائية للمحافظ
- تكرار البيانات إلى مواقع بديلة
- استعادة البيانات من النسخ الاحتياطية
- إدارة سجل النسخ الاحتياطية

### الفئات:
```php
require_once 'classes/DistributedStorage.php';
$storage = new DistributedStorage($pdo, '/backups');
```

### الجداول:
- `backup_logs`: سجل النسخ الاحتياطية
- `replication_logs`: سجل التكرار

### الاستخدام:
```php
// نسخة احتياطية من المحفظة
$storage->backupWalletData($wallet_id);

// نسخة احتياطية شاملة من قاعدة البيانات
$storage->fullDatabaseBackup('daily');

// تكرار النسخة الاحتياطية
$storage->replicateWalletBackup($wallet_id, '/replica_location');

// استعادة من نسخة احتياطية
$storage->restoreFromBackup($backup_id);

// تنظيف النسخ القديمة
$storage->cleanupOldBackups(30);
```

---

## 3. نظام التشفير المحسّن

### الميزات:
- تشفير AES-256-CBC مع إدارة مفاتيح آمنة
- توليد التوكنات الآمنة
- هاش كلمات المرور مع bcrypt
- تشفير البيانات الحساسة (JSON)
- تدوير مفاتيح التشفير

### الفئات:
```php
require_once 'classes/Encryption.php';
$encryption = new Encryption($master_key);
```

### الاستخدام:
```php
// تشفير المفتاح الخاص
$encrypted = $encryption->encryptPrivateKey($private_key);

// فك التشفير
$decrypted = $encryption->decryptPrivateKey($encrypted);

// توليد توكن آمن
$token = $encryption->generateSecureToken(32);

// توليد مفتاح API
$api_key = $encryption->generateAPIKey();

// تشفير بيانات JSON
$encrypted_json = $encryption->encryptJSONData(['data' => 'value']);

// فك تشفير JSON
$decrypted_json = $encryption->decryptJSONData($encrypted_json);

// إخفاء القيم الحساسة
$masked = $encryption->maskSensitiveValue('1234567890', 4);
```

---

## 4. نظام النسخ الاحتياطية التلقائية

### الميزات:
- جدولة نسخ احتياطية يومية/أسبوعية/شهرية
- تحقق من سلامة النسخة الاحتياطية
- سجل شامل للتنفيذ
- إعادة محاولة تلقائية

### الفئات:
```php
require_once 'classes/BackupScheduler.php';
$scheduler = new BackupScheduler($pdo, '/backups');
```

### الجداول:
- `backup_schedules`: جداول النسخ الاحتياطية
- `backup_schedule_logs`: سجل تنفيذ النسخ

### الاستخدام:
```php
// تفعيل النسخ الاحتياطية التلقائية
$scheduler->enableAutoBackup();

// جدولة نسخة احتياطية محددة
$scheduler->scheduleBackup('daily', '02:00:00');

// تشغيل النسخ المجدولة
$count = $scheduler->runScheduledBackups();

// التحقق من سلامة النسخة
$verification = $scheduler->verifyBackupIntegrity($backup_id);

// جلب جداول النسخ الفعالة
$schedules = $scheduler->getBackupSchedules();

// جلب سجل التنفيذ
$logs = $scheduler->getBackupLogs(50);
```

---

## 5. نظام التحقق من الهوية (KYC)

### الميزات:
- تحميل المستندات (PDF, صور)
- التحقق من صحة الملفات
- موافقة/رفض من المسؤول
- تسجيل شامل للإجراءات

### الفئات:
```php
require_once 'classes/KYCVerification.php';
$kyc = new KYCVerification($pdo);
```

### الجداول:
- `kyc_applications`: تطبيقات التحقق
- `kyc_data`: بيانات التحقق
- `kyc_documents`: المستندات المرفوعة
- `kyc_logs`: سجل الإجراءات

### الاستخدام:
```php
// بدء عملية التحقق
$kyc_id = $kyc->initiateKYCProcess($user_id, [
    'first_name' => 'أحمد',
    'last_name' => 'محمد',
    'date_of_birth' => '1990-01-01',
    'nationality' => 'السعودية',
    'address' => 'الرياض',
    'city' => 'الرياض',
    'state' => 'الرياض',
    'postal_code' => '11111',
    'country' => 'السعودية'
]);

// رفع مستند
$result = $kyc->uploadDocument($user_id, $kyc_id, 'national_id', $_FILES['document']);

// التحقق من المستند
$kyc->verifyDocument($document_id, true, $admin_id, 'وثيقة صحيحة');

// الموافقة على التطبيق
$kyc->approveKYCApplication($kyc_id, $admin_id);

// رفض التطبيق
$kyc->rejectKYCApplication($kyc_id, $admin_id, 'معلومات غير صحيحة');

// جلب حالة المستخدم
$status = $kyc->getKYCStatus($user_id);
```

---

## 6. نظام مكافحة غسل الأموال (AML)

### الميزات:
- تحليل المخاطر للمعاملات
- مراقبة سرعة المعاملات
- كشف أنماط التجزئة
- قائمة مراقبة المستخدمين
- تجميد الحسابات المريبة

### الفئات:
```php
require_once 'classes/AMLCompliance.php';
$aml = new AMLCompliance($pdo);
```

### الجداول:
- `aml_reports`: تقارير النشاط المريب
- `aml_freezes`: تجميدات الحسابات
- `aml_watchlist`: قائمة المراقبة
- `aml_logs`: سجل إجراءات AML

### الاستخدام:
```php
// تحليل المعاملة
$analysis = $aml->analyzeTransaction([
    'user_id' => 1,
    'amount' => 50000,
    'transaction_type' => 'buy',
    'coin_symbol' => 'BTC'
]);

// تقرير نشاط مريب
$report_id = $aml->reportSuspiciousActivity($user_id, $tx_id, 'تحويلات سريعة', ['amount' => 100000]);

// تجميد الحساب
$aml->freezeUserAccount($user_id, 'نشاط مريب', $admin_id);

// فك التجميد
$aml->unfreezeUserAccount($user_id, $admin_id, 'تم التحقق من الأمان');

// إضافة إلى قائمة المراقبة
$aml->addToWatchlist($user_id, 'معاملات كبيرة متكررة', $admin_id);

// جلب التقارير المعلقة
$reports = $aml->getPendingReports(20);

// إغلاق التقرير
$aml->closeReport($report_id, $admin_id, 'لا يوجد تجاوز');
```

---

## 7. نظام مكافحة تمويل الإرهاب (CFT)

### الميزات:
- فحص الكيانات المعينة
- كشف الكلمات المريبة
- فحص أنماط التوزيع
- تحقيقات شاملة
- حظر المعاملات

### الفئات:
```php
require_once 'classes/CFTCompliance.php';
$cft = new CFTCompliance($pdo);
```

### الجداول:
- `cft_blocks`: المعاملات المحجوبة
- `cft_designated_list`: قائمة الكيانات المعينة
- `cft_investigations`: التحقيقات
- `cft_logs`: سجل الإجراءات

### الاستخدام:
```php
// فحص المعاملة
$screening = $cft->screenTransaction($user_id, [
    'amount' => 100000,
    'to_wallet_id' => 5,
    'description' => 'تحويل آمن'
]);

// حظر المعاملة
$cft->blockTransaction($tx_id, 'محتوى مريب', $admin_id);

// إضافة كيان للقائمة المعينة
$cft->addToDesignatedList('الجماعة الإرهابية X', 'organization', 'منظمة إرهابية', $admin_id);

// بدء تحقيق
$inv_id = $cft->investigateUser($user_id, 'أنماط اشتباه', $admin_id);

// إغلاق التحقيق
$cft->closeInvestigation($inv_id, $admin_id, 'لا يوجد إرهاب');

// جلب التحقيقات الجارية
$investigations = $cft->getOngoingInvestigations();

// تقرير الامتثال
$report = $cft->generateComplianceReport('2024-01-01', '2024-12-31');
```

---

## واجهة برمجة التطبيقات (API)

جميع الميزات متاحة عبر `/api_compliance.php`:

```
POST /api_compliance.php?action=kyc_initiate
POST /api_compliance.php?action=kyc_upload_document
GET /api_compliance.php?action=kyc_status
POST /api_compliance.php?action=aml_analyze
POST /api_compliance.php?action=aml_freeze_account
GET /api_compliance.php?action=aml_pending_reports
POST /api_compliance.php?action=cft_screen
POST /api_compliance.php?action=cft_investigate
GET /api_compliance.php?action=cft_blocked_transactions
GET /api_compliance.php?action=cft_investigations
```

---

## التكامل مع النظام الحالي

### في api_transaction.php
```php
require_once 'classes/AMLCompliance.php';
require_once 'classes/CFTCompliance.php';

$aml = new AMLCompliance($pdo);
$cft = new CFTCompliance($pdo);

// قبل تنفيذ المعاملة
$aml_analysis = $aml->analyzeTransaction([
    'user_id' => $user_id,
    'amount' => $amount,
    'transaction_type' => $type
]);

$cft_screening = $cft->screenTransaction($user_id, $transaction_data);

if ($aml_analysis['requires_review'] || $cft_screening['blocked']) {
    // حفظ للمراجعة اليدوية
    $aml->reportSuspiciousActivity($user_id, null, 'معاملة تحتاج مراجعة', 
        ['aml_score' => $aml_analysis['risk_score'], 'cft_flags' => $cft_screening['flags']]);
}
```

### في admin.php
```php
require_once 'classes/KYCVerification.php';
require_once 'classes/AMLCompliance.php';
require_once 'classes/CFTCompliance.php';

$kyc = new KYCVerification($pdo);
$aml = new AMLCompliance($pdo);
$cft = new CFTCompliance($pdo);

// عرض تطبيقات KYC المعلقة
$pending_kyc = $kyc->getKYCApplicationsByStatus('pending', 20);

// عرض تقارير AML المعلقة
$pending_aml = $aml->getPendingReports(20);

// عرض التحقيقات الجارية
$ongoing_investigations = $cft->getOngoingInvestigations();
```

---

## إعدادات الأمان

### متغيرات البيئة المُوصى بها

```php
// في config.php أو ملف .env
define('ENCRYPTION_KEY', 'your_strong_encryption_key_change_in_production');
define('KYC_DOCUMENT_MAX_SIZE', 5242880); // 5MB
define('AML_DAILY_LIMIT', 100000);
define('AML_HOURLY_TRANSACTION_LIMIT', 50);
define('BACKUP_RETENTION_DAYS', 365);
```

### الأدوار والصلاحيات
- المسؤول: الوصول الكامل لجميع ميزات الامتثال
- المستخدم: رفع المستندات للتحقق من الهوية فقط
- مراجع الامتثال: مراجعة التقارير والتحقيقات

---

## الامتثال والمعايير

تم تطوير النظام طبقاً لـ:
- معايير FATF (Financial Action Task Force)
- قوانين AML/KYC الدولية
- معايير FSI (Financial Stability Institute)
- لوائح مكافحة تمويل الإرهاب

---

## الدعم والتطوير المستقبلي

الميزات المستقبلية المخطط لها:
1. التحقق البيومتري
2. التحقق من العنوان
3. فحص الائتمان
4. التكامل مع قواعد بيانات خارجية
5. الذكاء الاصطناعي للكشف عن الاحتيال

---

**آخر تحديث**: 2024
**الإصدار**: 1.0 - الإصدار النهائي
