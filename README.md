```bash
# Install dependencies and setup
# change db file 
# DB_DATABASE=C:\{projects}\order-webhook-service\database\database.sqlite

composer install
php artisan key:generate
echo.> database\database.sqlite   or # 3. Create fresh database using PHP (more reliable)
php -r "file_put_contents('database/database.sqlite', ''); echo 'Database created successfully!\n';"


php artisan migrate
php artisan queue:table
php artisan migrate


# Terminal 1 - Start Laravel Server
php artisan serve

# Terminal 2 - Start Queue Worker
php artisan queue:work


# Check system status
Invoke-RestMethod -Uri "http://localhost:8000/api/status"

# Submit a test order
$body = @{ 
    order_id = "ORD-test-123" 
    customer_email = "test@example.com" 
    total_amount = 199.99 
    items = @( 
        @{ 
            product_id = "PROD-001" 
            product_name = "Test Product" 
            quantity = 2 
            unit_price = 99.99 
        } 
    ) 
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/webhook/order" -Method Post -Body $body -ContentType "application/json"

# Retrieve the order
Invoke-RestMethod -Uri "http://localhost:8000/api/orders/ORD-test-123"

# Order create
.\test_webhook.ps1

# Order create
php test_api.php

```

✅ Idempotent Processing – Prevents duplicate orders
✅ Background Queue Processing – Asynchronous order handling
✅ Webhook Authentication – Secure incoming webhook verification
✅ RESTful API – Clean, predictable endpoints
✅ Real-time Monitoring – System status and metrics
✅ Data Validation – Payload validation with detailed errors
✅ Error Handling – Failed job tracking and retry capability


Database Schema

```bash
orders
├── id (PK)
├── order_id (Unique)
├── customer_email
├── total_amount
├── currency
├── status
├── shipping_address (JSON)
├── order_date
└── timestamps

order_items
├── id (PK)
├── order_id (FK)
├── product_id
├── product_name
├── quantity
├── unit_price
├── total_price
└── timestamps

processed_webhooks
├── id (PK)
├── webhook_id (Unique)
├── order_id
├── status (processing|processed|duplicate|failed)
├── payload (JSON)
└── timestamps
```

Workflow

```bash
Webhook Received → Validate Payload  
↓  
Idempotency Check → Verify not a duplicate  
↓  
Queue Job → Dispatch to background queue  
↓  
Background Processing → Create order and line items  
↓  
Status Update → Mark webhook as processed

```
