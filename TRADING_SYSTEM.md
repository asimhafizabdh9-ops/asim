# نظام التداول المتكامل 📊

## نظرة عامة

تم بناء نظام تداول متكامل وكامل يتيح للمستخدمين شراء وبيع العملات الرقمية مع مطابقة تلقائية للطلبات.

## المكونات الرئيسية

### 1. جداول قاعدة البيانات الجديدة

#### `trading_pairs`
- تخزين أزواج العملات المتاحة للتداول (BTC/USD, ETH/USD, إلخ)
- الحد الأدنى والأقصى للمبلغ

#### `orders`
- تخزين جميع طلبات البيع والشراء
- حالات الطلب: pending, partial, filled, cancelled
- تتبع الكمية المتبقية والمملوءة

#### `trades`
- تسجيل جميع الصفقات المنفذة
- ربط بين طلبات البيع والشراء
- تتبع الرسوم والحالة

#### `market_data`
- بيانات السوق الحية (آخر سعر، أعلى 24 ساعة، إلخ)
- عروض الأسعار (Bid/Ask)
- حجم التداول

### 2. الفئات (Classes)

#### `OrderBook.php`
**الوظائف الرئيسية:**
```php
// إنشاء طلب جديد
createOrder($user_id, $order_type, $base_coin, $quote_coin, $price, $amount)

// الحصول على دفتر الطلبات
getOrderBook($base_coin, $quote_coin, $depth = 20)

// طلبات المستخدم
getUserOrders($user_id, $base_coin, $quote_coin, $status, $limit)

// الطلبات المفتوحة
getOpenOrders($user_id)

// إلغاء طلب
cancelOrder($order_id, $user_id)

// بيانات السوق
getMarketData($base_coin, $quote_coin)
```

#### `TradingEngine.php`
**الوظائف الرئيسية:**
```php
// مطابقة الطلبات التلقائية
matchOrders($base_coin, $quote_coin)

// تنفيذ صفقة
executeTrade($buy_order_id, $sell_order_id, $price, $amount)

// الحصول على السجل التاريخي
getTrades($base_coin, $quote_coin, $limit)

// إحصائيات التداول
getTradeStats($base_coin, $quote_coin, $period)
```

### 3. API (api_trading.php)

#### المسارات المتاحة:

**`?action=create_order` (POST)**
```json
{
  "base_coin": "BTC",
  "quote_coin": "USD",
  "type": "buy",
  "price": 68000,
  "amount": 0.5
}
```

**`?action=cancel_order` (POST)**
```json
{
  "order_id": 123
}
```

**`?action=orderbook` (GET)**
```
?action=orderbook&base=BTC&quote=USD&depth=20
```

**`?action=my_orders` (GET)**
```
?action=my_orders&status=pending&base=BTC&quote=USD
```

**`?action=open_orders` (GET)**
```
?action=open_orders
```

**`?action=trades` (GET)**
```
?action=trades&base=BTC&quote=USD&limit=50
```

**`?action=my_trades` (GET)**
```
?action=my_trades&limit=50
```

**`?action=trade_stats` (GET)**
```
?action=trade_stats&base=BTC&quote=USD&period=24h
```

**`?action=trading_pairs` (GET)**
```
?action=trading_pairs
```

**`?action=market_data` (GET)**
```
?action=market_data&base=BTC&quote=USD
```

### 4. واجهة التداول (trading.php)

**الميزات:**
- ✅ عرض أزواج التداول المتاحة
- ✅ دفتر الطلبات الحي (Bid/Ask)
- ✅ بيانات السوق (أعلى، أقل، الحجم)
- ✅ نموذج إنشاء طلب جديد
- ✅ عرض الطلبات المفتوحة للمستخدم
- ✅ إمكانية إلغاء الطلبات

## سير عمل المطابقة والتنفيذ

```
1. المستخدم ينشئ طلب شراء/بيع
        ↓
2. يتم حفظ الطلب في جدول orders
        ↓
3. محرك التداول يبحث عن طلبات متطابقة
        ↓
4. عند العثور على تطابق:
   - التحقق من الأسعار (شراء >= بيع)
   - تحديث أرصدة المحافظ
   - إنشاء سجل صفقة
   - تحديث الطلبات (filled/partial)
   - تحديث بيانات السوق
        ↓
5. إرسال إشعار للمستخدمين بالصفقة
```

## آلية حساب الرسوم

- **نسبة الرسوم الافتراضية**: 0.1% (0.001)
- **للمشتري**: تطبق على إجمالي التكلفة
- **للبائع**: تطبق على الكمية المباعة

```
مثال:
- المشتري: 1 BTC بسعر 68,000 USD
- الرسوم = 68,000 × 0.1% = $68
- الرصيد النهائي = 68,000 - 68 = $67,932
```

## حالات الطلبات

| الحالة | الوصف |
|--------|--------|
| `pending` | في انتظار التنفيذ |
| `partial` | تم ملء جزء من الطلب |
| `filled` | تم ملء الطلب بالكامل |
| `cancelled` | تم إلغاء الطلب من قبل المستخدم |

## مثال على الاستخدام الكامل

### 1. إضافة زوج تداول جديد (Admin)
```php
$orderBook->addTradingPair('BTC', 'USD', 0.00000001, 1000000);
$orderBook->addTradingPair('ETH', 'USD', 0.00000001, 1000000);
```

### 2. المستخدم ينشئ طلب شراء
```
POST /api_trading.php?action=create_order
{
  "base_coin": "BTC",
  "quote_coin": "USD",
  "type": "buy",
  "price": 68000,
  "amount": 0.5
}
```

### 3. الحصول على دفتر الطلبات
```
GET /api_trading.php?action=orderbook&base=BTC&quote=USD
```

### 4. الحصول على طلبات المستخدم
```
GET /api_trading.php?action=my_orders
```

### 5. إلغاء طلب
```
POST /api_trading.php?action=cancel_order
{
  "order_id": 123
}
```

### 6. الحصول على السجل التاريخي للصفقات
```
GET /api_trading.php?action=trades&base=BTC&quote=USD
```

## متطلبات النظام

- PHP 7.4 أو أعلى
- MySQL 5.7 أو أعلى
- جداول المستخدمين والمحافظ موجودة

## الخطوات التالية

1. **تفعيل المطابقة التلقائية**
   - إضافة cron job لتشغيل مطابقة الطلبات كل دقيقة
   ```bash
   * * * * * php /path/auto_match.php
   ```

2. **إضافة رسوم ديناميكية**
   - إنشاء جدول رسوم
   - حساب رسوم بناءً على كمية التداول (VIP discounts)

3. **تنبيهات المستخدمين**
   - إرسال إشعارات عند ملء الطلب
   - إشعارات أسعار الأهداف

4. **الإحصائيات المتقدمة**
   - رسوم بيانية للأسعار
   - مؤشرات فنية (RSI, MACD, etc)

5. **التداول الهامشي**
   - القروض للتداول برافعة
   - إدارة المخاطر
