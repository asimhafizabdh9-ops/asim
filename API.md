# توثيق الـ API 📡

جميع الطلبات تتطلب جلسة نشطة (except registration و login)

## المصادقة 🔐

### تسجيل مستخدم جديد
**POST** `auth.php?action=register`

```json
{
  "email": "user@example.com",
  "password": "secure_password_123",
  "full_name": "علي محمد",
  "phone": "+966501234567"
}
```

**Response:**
```json
{
  "success": true,
  "user_id": 1,
  "message": "تم التسجيل بنجاح"
}
```

### تسجيل الدخول
**POST** `auth.php?action=login`

```json
{
  "email": "user@example.com",
  "password": "secure_password_123"
}
```

**Response:**
```json
{
  "success": true,
  "user_id": 1,
  "requires_2fa": false,
  "kyc_status": "verified",
  "message": "تم تسجيل الدخول بنجاح"
}
```

### الحصول على ملف المستخدم
**GET** `auth.php?action=profile`

**Response:**
```json
{
  "success": true,
  "user": {
    "id": 1,
    "email": "user@example.com",
    "full_name": "علي محمد",
    "kyc_status": "verified",
    "is_admin": false,
    "is_active": true,
    "last_login": "2025-10-30 12:00:00",
    "created_at": "2025-10-30 10:00:00"
  }
}
```

### تحديث الملف الشخصي
**POST** `auth.php?action=update-profile`

```json
{
  "full_name": "علي حمد",
  "phone": "+966501234568"
}
```

### تغيير كلمة المرور
**POST** `auth.php?action=change-password`

```json
{
  "old_password": "old_password_123",
  "new_password": "new_password_456"
}
```

### تسجيل الخروج
**GET** `auth.php?action=logout`

---

## المحافظ 💼

### إنشاء محفظة جديدة
**POST** `api_wallet.php?action=create`

```json
{
  "coin_symbol": "BTC",
  "wallet_type": "hot"
}
```

**Parameters:**
- `coin_symbol` (string): رمز العملة (BTC, ETH, USDT, إلخ)
- `wallet_type` (string): نوع المحفظة ("hot" أو "cold")

**Response:**
```json
{
  "success": true,
  "wallet_id": 5,
  "address": "0x1a2b3c4d5e6f7g8h9i0j",
  "message": "تم إنشاء المحفظة بنجاح"
}
```

### قائمة المحافظ
**GET** `api_wallet.php?action=list&type=hot`

**Parameters:**
- `type` (optional): "hot" أو "cold" (بدون لتحصل على الكل)

**Response:**
```json
{
  "success": true,
  "wallets": [
    {
      "id": 1,
      "coin_symbol": "BTC",
      "balance": "0.50000000",
      "reserved_balance": "0.10000000",
      "wallet_address": "0x1a2b3c4d5e6f7g8h9i0j",
      "wallet_type": "hot",
      "status": "active",
      "created_at": "2025-10-30 10:00:00"
    }
  ]
}
```

### رصيد المحفظة
**GET** `api_wallet.php?action=balance&wallet_id=1`

**Response:**
```json
{
  "success": true,
  "balance": {
    "available": 0.40000000,
    "reserved": 0.10000000,
    "total": 0.50000000
  }
}
```

### التحويل بين المحافظ
**POST** `api_wallet.php?action=transfer`

```json
{
  "from_wallet_id": 1,
  "to_wallet_id": 2,
  "amount": 0.5,
  "fee": 0.001
}
```

---

## المعاملات 💳

### شراء عملة
**POST** `api_transaction.php?action=buy`

```json
{
  "coin_symbol": "BTC",
  "amount_usd": 50000,
  "current_price": 68000
}
```

**Response:**
```json
{
  "success": true,
  "transaction_id": 42,
  "reference_code": "TX123450OCTOBEROC",
  "coin_received": 0.73529412,
  "fee": 50.00,
  "message": "تم الشراء بنجاح"
}
```

### بيع عملة
**POST** `api_transaction.php?action=sell`

```json
{
  "coin_symbol": "BTC",
  "amount": 0.5,
  "current_price": 68000
}
```

**Response:**
```json
{
  "success": true,
  "transaction_id": 43,
  "reference_code": "TX123451OCTOBEROC",
  "usd_received": 33999.50,
  "fee": 100.50,
  "message": "تم البيع بنجاح"
}
```

### تحويل بين العملات
**POST** `api_transaction.php?action=convert`

```json
{
  "from_coin": "BTC",
  "to_coin": "ETH",
  "amount": 0.5,
  "exchange_rate": 19.43
}
```

**Response:**
```json
{
  "success": true,
  "transaction_id": 44,
  "reference_code": "TX123452OCTOBEROC",
  "amount_received": 9.71500000,
  "fee": 0.00857500,
  "message": "تم التحويل بنجاح"
}
```

### سجل المعاملات
**GET** `api_transaction.php?action=history&page=1`

**Response:**
```json
{
  "success": true,
  "transactions": [
    {
      "id": 44,
      "user_id": 1,
      "transaction_type": "transfer",
      "from_coin": "BTC",
      "to_coin": "ETH",
      "from_amount": "0.50000000",
      "to_amount": "9.71500000",
      "status": "confirmed",
      "reference_code": "TX123452OCTOBEROC",
      "created_at": "2025-10-30 12:30:00"
    }
  ]
}
```

### تفاصيل معاملة
**GET** `api_transaction.php?action=details&id=44`

---

## الإدارة (Admin API) 👑

### مقاييس النظام
**GET** `api_admin.php?action=metrics`

**Response:**
```json
{
  "success": true,
  "metrics": {
    "total_users": 150,
    "verified_users": 120,
    "total_transactions": 2500,
    "trading_volume": 5000000,
    "total_fees_collected": 12500,
    "wallet_balances": [
      {
        "wallet_type": "hot",
        "balance": 250000
      }
    ]
  }
}
```

### قائمة المستخدمين
**GET** `api_admin.php?action=users&page=1`

**Response:**
```json
{
  "success": true,
  "users": [
    {
      "id": 1,
      "email": "user@example.com",
      "full_name": "علي محمد",
      "kyc_status": "verified",
      "is_active": true,
      "created_at": "2025-10-30 10:00:00"
    }
  ]
}
```

### تفاصيل مستخدم
**GET** `api_admin.php?action=user-details&user_id=1`

### الموافقة على KYC
**POST** `api_admin.php?action=approve-kyc`

```json
{
  "user_id": 5,
  "notes": "تم التحقق من البيانات بنجاح"
}
```

### رفض KYC
**POST** `api_admin.php?action=reject-kyc`

```json
{
  "user_id": 5,
  "reason": "بيانات غير صحيحة"
}
```

### تعليق مستخدم
**POST** `api_admin.php?action=suspend-user`

```json
{
  "user_id": 5,
  "reason": "نشاط مريب"
}
```

### إعادة تفعيل مستخدم
**POST** `api_admin.php?action=unsuspend-user`

```json
{
  "user_id": 5
}
```

### سجل التدقيق
**GET** `api_admin.php?action=audit-logs&limit=50&offset=0`

### جميع المعاملات
**GET** `api_admin.php?action=transactions&page=1`

### المعاملات المعلقة
**GET** `api_admin.php?action=pending-transactions`

### تأكيد معاملة
**POST** `api_admin.php?action=confirm-transaction`

```json
{
  "transaction_id": 44,
  "tx_hash": "0x1a2b3c4d5e6f7g8h9i0j1k2l3m4n5o6p"
}
```

### تعيين العمولات
**POST** `api_admin.php?action=set-fees`

```json
{
  "fee_type": "buy",
  "from_coin": "USD",
  "to_coin": "BTC",
  "percentage": 0.5,
  "fixed_amount": 0,
  "min_fee": 1,
  "max_fee": 1000
}
```

---

## رموز الأخطاء 🚨

| الكود | الرسالة |
|------|--------|
| 200 | نجاح |
| 400 | طلب غير صحيح |
| 401 | غير مصرح (يجب تسجيل الدخول) |
| 403 | بدون صلاحيات (يجب كونك إداري) |
| 404 | غير موجود |
| 500 | خطأ في الخادم |

---

## أمثلة استخدام JavaScript 📝

```javascript
// تسجيل مستخدم جديد
async function register(email, password, full_name) {
  const res = await fetch('auth.php?action=register', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({email, password, full_name})
  });
  return res.json();
}

// شراء عملة
async function buyBTC(amount_usd, current_price) {
  const res = await fetch('api_transaction.php?action=buy', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
      coin_symbol: 'BTC',
      amount_usd,
      current_price
    })
  });
  return res.json();
}

// الحصول على المحافظ
async function getWallets() {
  const res = await fetch('api_wallet.php?action=list');
  return res.json();
}
```

---

**التحديث الأخير:** 2025-10-30
