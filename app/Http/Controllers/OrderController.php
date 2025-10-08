<?php
// app/Http/Controllers/OrderController.php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function show(string $orderId): JsonResponse
    {
        $order = Order::with('items')
            ->where('order_id', $orderId)
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        return response()->json([
            'order' => $order,
            'items' => $order->items
        ]);
    }

    public function status(): JsonResponse
    {
        $stats = \App\Models\ProcessedWebhook::selectRaw('
            COUNT(*) as total_webhooks,
            SUM(CASE WHEN status = "processed" THEN 1 ELSE 0 END) as processed_orders,
            SUM(CASE WHEN status = "duplicate" THEN 1 ELSE 0 END) as duplicate_webhooks,
            SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed_webhooks
        ')->first();

        return response()->json([
            'total_webhooks_received' => (int) $stats->total_webhooks,
            'orders_successfully_stored' => (int) $stats->processed_orders,
            'duplicate_webhooks_ignored' => (int) $stats->duplicate_webhooks,
            'failed_webhooks' => (int) $stats->failed_webhooks,
            'success_rate' => $stats->total_webhooks > 0
                ? round(($stats->processed_orders / $stats->total_webhooks) * 100, 2)
                : 0
        ]);
    }
}
