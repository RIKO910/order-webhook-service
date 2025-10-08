php artisan migrate
php artisan serve
php artisan queue:work


Invoke-RestMethod -Uri "http://localhost:8000/api/status"


$body = @{
order_id = "ORD-final-test"
customer_email = "final@example.com"
total_amount = 199.99
items = @(
@{
product_id = "PROD-FINAL"
product_name = "Final Test Product"
quantity = 2
unit_price = 99.99
}
)
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/webhook/order" -Method Post -Body $body -ContentType "application/json"



Invoke-RestMethod -Uri "http://localhost:8000/api/orders/ORD-final-test"



.\test_webhook.ps1

php test_api.php
