# دليل التنفيذ المتقدم

## كيفية استخدام الأنظمة المتقدمة الحالية

---

## 1. نظام TimeSeries (السلاسل الزمنية)

### التثبيت والتهيئة

```php
<?php
require_once 'classes/TimeSeries.php';

$timeseries = new TimeSeries($pdo);

// تسجيل بيانات السوق كل ساعة
$timeseries->recordMarketData(
    'bitcoin',           // coin_id
    'BTC',              // coin_symbol
    'Bitcoin',          // coin_name
    42500.50,           // price
    850000000000,       // market_cap
    28000000000,        // volume_24h
    2.5                 // change_24h
);
```

### جلب البيانات التاريخية

```php
// آخر 30 يوماً من بيانات BTC
$history = $timeseries->getMarketDataHistory('BTC', 30);

foreach ($history as $record) {
    echo "التاريخ: " . $record['recorded_at'];
    echo " السعر: " . $record['price'];
}
```

### تحليل أداء المستخدم

```php
// تحليل تداول المستخدم في آخر 30 يوماً
$analytics = $timeseries->getUserTradingAnalytics($user_id, 30);

foreach ($analytics as $stat) {
    echo "نوع: " . $stat['transaction_type'];
    echo " العملة: " . $stat['coin_symbol'];
    echo " العدد: " . $stat['trade_count'];
    echo " الإجمالي: " . $stat['total_amount'];
}
```

---

## 2. نظام التخزين الموزع (DistributedStorage)

### النسخ الاحتياطية اليدوية

```php
<?php
require_once 'classes/DistributedStorage.php';

$storage = new DistributedStorage($pdo, '/backups');

// نسخة احتياطية من محفظة محددة
$storage->backupWalletData($wallet_id);

// نسخة احتياطية شاملة من قاعدة البيانات
$storage->fullDatabaseBackup('manual');

// تكرار النسخة إلى موقع بديل
$storage->replicateWalletBackup($wallet_id, '/cloud_backup');
```

### استعادة البيانات

```php
// جلب سجل النسخ الاحتياطية
$backups = $storage->getBackupHistory(10);

foreach ($backups as $backup) {
    echo "الملف: " . $backup['file_path'];
    echo " الحجم: " . $backup['file_size'];
    echo " التاريخ: " . $backup['created_at'];
}

// استعادة من نسخة احتياطية محددة
if ($storage->restoreFromBackup($backup_id)) {
    echo "تم الاستعادة بنجاح";
}
```

---

## 3. نظام التشفير المحسّن (Encryption)

### تشفير البيانات الحساسة

```php
<?php
require_once 'classes/Encryption.php';

$encryption = new Encryption();

// تشفير المفتاح الخاص
$private_key = "5KN7MzqK5wt2TP1fQCYyHKSfkuYQTF3Jkz3FqRvpFfxL3YDqG8";
$encrypted_key = $encryption->encryptPrivateKey($private_key);

// تخزين في قاعدة البيانات
$stmt = $pdo->prepare("UPDATE wallets SET private_key_encrypted = ? WHERE id = ?");
$stmt->execute([$encrypted_key, $wallet_id]);

// فك التشفير عند الحاجة
$decrypted_key = $encryption->decryptPrivateKey($encrypted_key);
```

### توليد التوكنات الآمنة

```php
// توليد API Key
$api_key = $encryption->generateAPIKey();
// مثال: ck_a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6

// توليد توكن آمن
$token = $encryption->generateSecureToken(32);

// هاش التوكن قبل التخزين
$token_hash = hash('sha256', $token);
```

### تشفير البيانات المعقدة

```php
// تشفير بيانات JSON
$user_data = [
    'email' => 'user@example.com',
    'kyc_status' => 'verified',
    'risk_score' => 25
];

$encrypted_json = $encryption->encryptJSONData($user_data);

// فك التشفير
$decrypted_data = $encryption->decryptJSONData($encrypted_json);
```

---

## 4. نظام النسخ الاحتياطية التلقائية (BackupScheduler)

### تفعيل النسخ الآلية

```php
<?php
require_once 'classes/BackupScheduler.php';

$scheduler = new BackupScheduler($pdo, '/backups');

// تفعيل جميع النسخ الاحتياطية المجدولة
$scheduler->enableAutoBackup();

// أو جدولة محددة
$scheduler->scheduleBackup('daily', '02:00:00');    // يومياً الساعة 2 صباحاً
$scheduler->scheduleBackup('weekly', '03:00:00');   // أسبوعياً الساعة 3 صباحاً
$scheduler->scheduleBackup('monthly', '04:00:00');  // شهرياً الساعة 4 صباحاً
```

### تشغيل النسخ المجدولة (Cron Job)

```bash
# في crontab - تشغيل كل ساعة
0 * * * * php /path/to/backup_runner.php

# أو في Windows Task Scheduler
# قم بجدولة المهمة كل ساعة لتشغيل backup_runner.php
```

### ملف backup_runner.php

```php
<?php
require_once 'config.php';
require_once 'classes/BackupScheduler.php';

$scheduler = new BackupScheduler($pdo, '/backups');

// تشغيل النسخ المجدولة
$count = $scheduler->runScheduledBackups();

echo "تم تشغيل " . $count . " نسخة احتياطية\n";

// التحقق من السلامة
$logs = $scheduler->getBackupLogs(5);
foreach ($logs as $log) {
    if ($log['status'] === 'completed') {
        $scheduler->verifyBackupIntegrity($log['id']);
    }
}
?>
```

---

## 5. نظام التحقق من الهوية (KYC)

### بدء عملية التحقق

```php
<?php
require_once 'classes/KYCVerification.php';

$kyc = new KYCVerification($pdo);

// بدء عملية التحقق
$kyc_id = $kyc->initiateKYCProcess($_SESSION['user_id'], [
    'first_name' => 'أحمد',
    'last_name' => 'محمد',
    'date_of_birth' => '1990-01-15',
    'nationality' => 'السعودية',
    'address' => 'شارع الملك فهد',
    'city' => 'الرياض',
    'state' => 'الرياض',
    'postal_code' => '11111',
    'country' => 'المملكة العربية السعودية'
]);
```

### رفع المستندات

```php
// في نموذج HTML
// <form method="POST" enctype="multipart/form-data">
//     <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png">
//     <input type="hidden" name="kyc_app_id" value="<?php echo $kyc_id; ?>">
//     <input type="hidden" name="document_type" value="national_id">
//     <button type="submit">رفع المستند</button>
// </form>

// في الكود
$result = $kyc->uploadDocument(
    $_SESSION['user_id'],
    $_POST['kyc_app_id'],
    $_POST['document_type'],  // مثل: national_id, passport, address_proof
    $_FILES['document']
);

if ($result['success']) {
    echo "تم رفع المستند بنجاح: " . $result['document_id'];
}
```

### التحقق من المستندات (المسؤول)

```php
// عرض المستندات المنتظرة
$pending = $kyc->getKYCApplicationsByStatus('pending', 20);

foreach ($pending as $app) {
    $documents = $kyc->getKYCDocuments($app['id']);
    
    foreach ($documents as $doc) {
        // الموافقة على المستند
        $kyc->verifyDocument($doc['id'], true, $admin_id, 'وثيقة صحيحة');
    }
}

// الموافقة على التطبيق
$kyc->approveKYCApplication($kyc_app_id, $admin_id);

// أو الرفض
$kyc->rejectKYCApplication($kyc_app_id, $admin_id, 'معلومات غير صحيحة');
```

### جلب حالة المستخدم

```php
$status = $kyc->getKYCStatus($user_id);

if ($status['status'] === 'approved') {
    echo "تم التحقق من المستخدم";
} elseif ($status['status'] === 'rejected') {
    echo "تم رفض التحقق: " . $status['rejection_reason'];
} else {
    echo "التحقق قيد الانتظار";
}
```

---

## 6. نظام مكافحة غسل الأموال (AML)

### تحليل المعاملات

```php
<?php
require_once 'classes/AMLCompliance.php';

$aml = new AMLCompliance($pdo);

// قبل تنفيذ أي معاملة
$analysis = $aml->analyzeTransaction([
    'user_id' => $user_id,
    'amount' => $amount,
    'transaction_type' => 'buy',
    'coin_symbol' => 'BTC'
]);

// التحقق من المخاطر
if ($analysis['requires_review']) {
    // تقرير النشاط المريب
    $aml->reportSuspiciousActivity(
        $user_id,
        $transaction_id,
        'معاملة تحتاج مراجعة',
        $analysis['flags']
    );
    
    // عدم تنفيذ المعاملة
    return ['success' => false, 'message' => 'المعاملة قيد المراجعة'];
}

// تنفيذ المعاملة
executeTransaction($transaction_data);
```

### إدارة الحسابات المريبة

```php
// تجميد الحساب
$aml->freezeUserAccount($user_id, 'نشاط مريب', $admin_id);

// إضافة إلى قائمة المراقبة
$aml->addToWatchlist($user_id, 'معاملات غير عادية', $admin_id);

// جلب التقارير المعلقة
$pending_reports = $aml->getPendingReports(20);

foreach ($pending_reports as $report) {
    // مراجعة التقرير
    if (report_is_valid($report)) {
        $aml->freezeUserAccount($report['user_id'], $report['reason'], $admin_id);
    } else {
        $aml->closeReport($report['id'], $admin_id, 'لا يوجد تجاوز');
    }
}

// فك التجميد بعد المراجعة
$aml->unfreezeUserAccount($user_id, $admin_id, 'تم التحقق من الأمان');
```

---

## 7. نظام مكافحة تمويل الإرهاب (CFT)

### فحص المعاملات

```php
<?php
require_once 'classes/CFTCompliance.php';

$cft = new CFTCompliance($pdo);

// فحص المعاملة
$screening = $cft->screenTransaction($user_id, [
    'amount' => $amount,
    'to_wallet_id' => $to_wallet_id,
    'description' => $description
]);

// إذا تم الحظر
if ($screening['blocked']) {
    $cft->blockTransaction($transaction_id, 'محتوى مريب', $admin_id);
    return ['success' => false, 'message' => 'المعاملة محظورة'];
}
```

### التحقيقات

```php
// بدء تحقيق
$investigation_id = $cft->investigateUser(
    $user_id,
    'أنماط معاملات مريبة',
    $admin_id
);

// بعد الانتهاء من التحقيق
$cft->closeInvestigation(
    $investigation_id,
    $admin_id,
    'نتيجة التحقيق: لا يوجد نشاط إرهابي'
);

// جلب التحقيقات الجارية
$investigations = $cft->getOngoingInvestigations();
```

### إدارة القائمة المعينة

```php
// إضافة كيان إلى القائمة
$cft->addToDesignatedList(
    'جماعة الإرهاب X',
    'organization',
    'منظمة إرهابية معروفة',
    $admin_id
);

// جلب المعاملات المحجوبة
$blocked = $cft->getBlockedTransactions(50);

// إزالة من القائمة (بعد التحقق)
$cft->removeFromDesignatedList($entity_id, $admin_id);
```

---

## 8. تقارير الامتثال

### إنشاء التقارير

```php
<?php
// تقرير شهري للامتثال
$report = $cft->generateComplianceReport('2024-01-01', '2024-01-31');

echo "إجمالي الإجراءات: " . $report['total_actions'] . "\n";
echo "المعاملات المحجوبة: " . $report['blocked_transactions'] . "\n";
echo "التحقيقات: " . $report['investigations'] . "\n";
echo "الحظر: " . $report['blocks'] . "\n";

// تقرير AML
$aml_report = [
    'pending_reviews' => count($aml->getPendingReports(999)),
    'frozen_accounts' => get_frozen_accounts_count(),
    'watchlist_count' => get_watchlist_count()
];

// حفظ التقرير
save_compliance_report($report, $aml_report);
```

---

## 9. أفضل الممارسات

### الأمان:
```php
// استخدم مفاتيح قوية للتشفير
define('ENCRYPTION_KEY', bin2hex(random_bytes(32)));

// تحديث المفاتيح بانتظام
$encryption->rotateEncryptionKey($old_key, $new_key, $pdo, 'wallets', 'private_key_encrypted');

// تسجيل جميع الإجراءات الحساسة
error_log("حساس: تم فك تشفير مفتاح خاص للمحفظة $wallet_id");
```

### الأداء:
```php
// استخدم التخزين المؤقت للبيانات الثقيلة
$cache_key = 'kyc_pending_' . $year . '_' . $month;
if (!$pending = $cache->get($cache_key)) {
    $pending = $kyc->getKYCApplicationsByStatus('pending', 20);
    $cache->set($cache_key, $pending, 3600);
}
```

### الامتثال:
```php
// افحص AML/CFT قبل أي معاملة كبيرة
if ($amount > 10000) {
    $analysis = $aml->analyzeTransaction($transaction_data);
    if ($analysis['risk_level'] === 'high') {
        // احفظ للمراجعة اليدوية
        require_manual_review($transaction_data);
    }
}
```

---

## 10. استكشاف الأخطاء

### المشاكل الشائعة:

**المشكلة:** "ملف المستند غير موجود"
```php
// تحقق من مسار التحميل
if (!is_dir(__DIR__ . '/kyc_documents/users/' . $user_id)) {
    mkdir(__DIR__ . '/kyc_documents/users/' . $user_id, 0755, true);
}
```

**المشكلة:** "فشل التشفير"
```php
// تأكد من تثبيت OpenSSL
if (!extension_loaded('openssl')) {
    die('OpenSSL غير مثبت');
}
```

**المشكلة:** "النسخة الاحتياطية بطيئة جداً"
```php
// استخدم جدولة في وقت الذروة المنخفضة
$scheduler->scheduleBackup('daily', '03:00:00');  // 3 صباحاً
```

---

## الدعم والمساعدة

للمزيد من المساعدة، راجع:
- `ADVANCED_FEATURES.md` - شرح مفصل للميزات
- `FUTURE_ROADMAP.md` - خطط التطوير المستقبلية
- سجلات الأخطاء في `/logs`

---

**آخر تحديث:** 2024
**الإصدار:** 1.0
