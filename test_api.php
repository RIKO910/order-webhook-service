<?php
$payload = [
    'order_id' => 'ORD-' . uniqid(),
    'customer_email' => 'test@example.com',
    'total_amount' => 149.99,
    'currency' => 'USD',
    'status' => 'pending',
    'shipping_address' => [
        'name' => 'API Test User',
        'street' => '123 API Street',
        'city' => 'API City',
        'country' => 'US'
    ],
    'items' => [
        [
            'product_id' => 'PROD-300',
            'product_name' => 'API Test Product',
            'quantity' => 3,
            'unit_price' => 49.99
        ]
    ]
];

$url = 'http://localhost:8000/api/webhook/order';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-Webhook-Signature: test',
        'X-Webhook-ID: ' . uniqid()
    ]
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo "API Test:\n";
echo "HTTP Code: $httpCode\n";
echo "Response: $response\n";

curl_close($ch);
