$payload = @{
    order_id = "ORD-" + [System.Guid]::NewGuid().ToString()
    customer_email = "customer@example.com"
    total_amount = 150.00
    currency = "USD"
    status = "pending"
    shipping_address = @{
        name = "Jane Smith"
        street = "456 Oak Ave"
        city = "Somewhere"
        country = "US"
    }
    items = @(
        @{
            product_id = "PROD-100"
            product_name = "Premium Widget"
            quantity = 1
            unit_price = 150.00
        }
    )
}

$jsonPayload = $payload | ConvertTo-Json -Depth 10

$headers = @{
    "Content-Type" = "application/json"
    "X-Webhook-Signature" = "test-signature"
    "X-Webhook-ID" = [System.Guid]::NewGuid().ToString()
}

try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/webhook/order" -Method Post -Body $jsonPayload -Headers $headers
    Write-Host "SUCCESS: " -ForegroundColor Green -NoNewline
    Write-Host ($response | ConvertTo-Json)
} catch {
    Write-Host "ERROR: $($_.Exception.Message)" -ForegroundColor Red
    Write-Host "Response: $($_.Exception.Response)" -ForegroundColor Yellow
}
