# دليل البدء السريع - نظام التداول 🚀

## التثبيت والإعداد

### 1. تفعيل جداول قاعدة البيانات
```bash
# قم بزيارة install.php أو استدعاء:
php setup_trading.php
```

### 2. إضافة أزواج التداول الأساسية
```php
<?php
require_once 'config.php';
require_once 'classes/OrderBook.php';

$orderBook = new OrderBook($pdo);

$orderBook->addTradingPair('BTC', 'USD', 0.00000001, 1000000);
$orderBook->addTradingPair('ETH', 'USD', 0.00000001, 1000000);
$orderBook->addTradingPair('USDT', 'USD', 0.0001, 1000000);
?>
```

## الوصول للواجهات

### 1. لوحة التداول الرئيسية
```
URL: /trading.php
```
**الميزات:**
- عرض دفتر الطلبات الحي
- بيانات السوق
- إنشاء طلبات جديدة
- عرض طلباتك المفتوحة

### 2. API للتداول
```
URL: /api_trading.php?action=...
```

## أمثلة الاستخدام

### ✅ إنشاء طلب شراء
```bash
curl -X POST http://localhost/api_trading.php?action=create_order \
  -H "Content-Type: application/json" \
  -d '{
    "base_coin": "BTC",
    "quote_coin": "USD",
    "type": "buy",
    "price": 68000,
    "amount": 0.5
  }'
```

**الرد:**
```json
{
  "success": true,
  "order_id": 123,
  "message": "تم إنشاء الطلب بنجاح"
}
```

### ✅ عرض دفتر الطلبات
```bash
curl http://localhost/api_trading.php?action=orderbook&base=BTC&quote=USD
```

**الرد:**
```json
{
  "success": true,
  "pair": "BTC/USD",
  "orderbook": {
    "bids": [
      {"price": 68000, "total_amount": 5.5, "count": 10},
      {"price": 67500, "total_amount": 12.3, "count": 8}
    ],
    "asks": [
      {"price": 68500, "total_amount": 3.2, "count": 5},
      {"price": 69000, "total_amount": 8.1, "count": 6}
    ]
  },
  "market_data": {
    "bid": 68000,
    "ask": 68500,
    "last_price": 68200,
    "volume_24h": 1250.5
  }
}
```

### ✅ عرض طلباتك المفتوحة
```bash
curl http://localhost/api_trading.php?action=open_orders
```

**الرد:**
```json
{
  "success": true,
  "orders": [
    {
      "id": 123,
      "order_type": "buy",
      "base_coin": "BTC",
      "quote_coin": "USD",
      "price": 68000,
      "original_amount": 0.5,
      "filled_amount": 0.25,
      "remaining_amount": 0.25,
      "status": "partial",
      "created_at": "2025-01-15 10:30:00"
    }
  ],
  "total": 1
}
```

### ✅ إلغاء طلب
```bash
curl -X POST http://localhost/api_trading.php?action=cancel_order \
  -H "Content-Type: application/json" \
  -d '{"order_id": 123}'
```

**الرد:**
```json
{
  "success": true,
  "message": "تم إلغاء الطلب بنجاح",
  "refunded_amount": 0.25
}
```

### ✅ عرض السجل التاريخي للصفقات
```bash
curl http://localhost/api_trading.php?action=trades&base=BTC&quote=USD&limit=10
```

**الرد:**
```json
{
  "success": true,
  "pair": "BTC/USD",
  "trades": [
    {
      "id": 1,
      "buy_order_id": 123,
      "sell_order_id": 124,
      "buyer_id": 1,
      "seller_id": 2,
      "price": 68100,
      "amount": 0.25,
      "total": 17025,
      "buyer_fee": 17.025,
      "seller_fee": 0.000025,
      "status": "completed",
      "created_at": "2025-01-15 10:35:00"
    }
  ],
  "total": 1
}
```

### ✅ عرض طلباتك من الصفقات
```bash
curl http://localhost/api_trading.php?action=my_trades&limit=50
```

### ✅ عرض إحصائيات التداول
```bash
curl http://localhost/api_trading.php?action=trade_stats&base=BTC&quote=USD&period=24h
```

**الرد:**
```json
{
  "success": true,
  "pair": "BTC/USD",
  "period": "24h",
  "stats": {
    "total_trades": 150,
    "total_volume": 125.5,
    "avg_price": 68150,
    "min_price": 67800,
    "max_price": 68500,
    "total_value": 8551937.5
  }
}
```

## المطابقة التلقائية

### طريقة يدوية (Admin)
```bash
curl http://localhost/api_trading.php?action=match_orders&base=BTC&quote=USD
```

### طريقة تلقائية عبر Cron Job
```bash
# أضف هذا السطر إلى crontab لتشغيل كل دقيقة
* * * * * php /var/www/html/auto_match.php >> /var/log/trading-match.log 2>&1
```

## جداول البيانات الجديدة

### trading_pairs
| العمود | النوع | الوصف |
|--------|--------|--------|
| id | INT | المعرف الفريد |
| base_coin | VARCHAR | العملة الأساسية (BTC) |
| quote_coin | VARCHAR | عملة الاقتباس (USD) |
| min_amount | DECIMAL | الحد الأدنى للتداول |
| max_amount | DECIMAL | الحد الأقصى للتداول |
| is_active | BOOLEAN | هل الزوج نشط |

### orders
| العمود | النوع | الوصف |
|--------|--------|--------|
| id | INT | معرف الطلب |
| user_id | INT | المستخدم |
| order_type | ENUM | buy أو sell |
| base_coin | VARCHAR | العملة الأساسية |
| quote_coin | VARCHAR | عملة الاقتباس |
| price | DECIMAL | سعر الطلب |
| original_amount | DECIMAL | الكمية الأصلية |
| filled_amount | DECIMAL | الكمية المملوءة |
| remaining_amount | DECIMAL | الكمية المتبقية |
| status | ENUM | pending, partial, filled, cancelled |

### trades
| العمود | النوع | الوصف |
|--------|--------|--------|
| id | INT | معرف الصفقة |
| buy_order_id | INT | طلب الشراء |
| sell_order_id | INT | طلب البيع |
| buyer_id | INT | المشتري |
| seller_id | INT | البائع |
| price | DECIMAL | سعر التنفيذ |
| amount | DECIMAL | الكمية |
| total | DECIMAL | الإجمالي |
| buyer_fee | DECIMAL | رسم المشتري |
| seller_fee | DECIMAL | رسم البائع |

### market_data
| العمود | النوع | الوصف |
|--------|--------|--------|
| base_coin | VARCHAR | العملة الأساسية |
| quote_coin | VARCHAR | عملة الاقتباس |
| last_price | DECIMAL | آخر سعر |
| highest_24h | DECIMAL | أعلى 24 ساعة |
| lowest_24h | DECIMAL | أقل 24 ساعة |
| volume_24h | DECIMAL | حجم التداول |
| bid | DECIMAL | أفضل عرض شراء |
| ask | DECIMAL | أفضل عرض بيع |

## معدلات الرسوم

| نوع الرسم | المعدل |
|---------|--------|
| رسم البيع/الشراء | 0.1% (0.001) |
| حساب | (السعر × الكمية) × 0.1% |

## معالجة الأخطاء

### أخطاء شائعة

1. **طلب غير موجود**
   ```json
   {"success": false, "message": "الطلب غير موجود أو لا يمكن إلغاؤه"}
   ```

2. **محفظة غير موجودة**
   ```json
   {"success": false, "message": "المحفظة غير موجودة"}
   ```

3. **بيانات غير صحيحة**
   ```json
   {"success": false, "message": "بيانات غير صحيحة"}
   ```

4. **غير مصرح**
   ```json
   {"success": false, "message": "غير مصرح"}
   ```

## الميزات التالية المخطط لها

- [ ] الرسوم البيانية التفاعلية
- [ ] مؤشرات فنية (RSI, MACD)
- [ ] التداول الهامشي
- [ ] التنبيهات الفورية
- [ ] المزيد من أزواج التداول
- [ ] التداول المتقدم (Stop Loss, Take Profit)
